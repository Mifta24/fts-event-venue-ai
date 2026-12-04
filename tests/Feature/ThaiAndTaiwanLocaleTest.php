<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\SpaceInventory;
use App\Models\User;
use App\Models\Venue;
use App\Services\CurrencyConverter;
use App\Services\Planner\ContentGuard;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ThaiAndTaiwanLocaleTest extends TestCase
{
    use RefreshDatabase;

    private Venue $venue;

    private string $eventDate;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config(['services.fx.feed' => 'https://fx.test/latest', 'services.fx.fallback_feed' => 'https://fx2.test/{base}']);
        Http::fake([
            'fx.test/*' => Http::response(['rates' => ['JPY' => 0.0092, 'USD' => 0.00006, 'THB' => 0.0019]]),
            'fx2.test/*' => Http::response(['rates' => ['TWD' => 0.0018, 'THB' => 9]]),
        ]);

        $this->venue = Venue::create([
            'name' => 'Demo', 'slug' => 'demo', 'public_status' => 'published', 'currency' => 'IDR', 'timezone' => 'Asia/Makassar',
            'default_locale' => 'id', 'deposit_percent' => 30,
        ]);
        $space = $this->venue->spaces()->create([
            'name' => 'Aurora Hall', 'slug' => 'aurora-hall', 'base_price' => 40000000, 'layouts' => ['banquet' => 200, 'theatre' => 300],
            'is_active' => true, 'sort_order' => 0,
            'translations' => ['th' => ['name' => 'ออโรร่า ฮอลล์'], 'zh' => ['name' => '極光大廳']],
        ]);
        $this->eventDate = CarbonImmutable::now('Asia/Makassar')->addDays(20)->toDateString();
        SpaceInventory::create(['space_id' => $space->id, 'event_date' => $this->eventDate, 'total_units' => 1, 'booked_units' => 0, 'price' => 40000000]);
    }

    private function event(string $locale, array $extra = []): array
    {
        return ['space_slug' => 'aurora-hall', 'event_start' => $this->eventDate, 'event_end' => $this->eventDate, 'event_type' => 'conference', 'guests' => 150, 'setup_style' => 'banquet', 'locale' => $locale, ...$extra];
    }

    public function test_every_page_renders_in_thai_and_taiwan_chinese_with_their_own_currency(): void
    {
        foreach (['/demo', '/demo/spaces', '/demo/spaces/aurora-hall', '/demo/facilities', '/demo/info', '/demo/staff', '/demo/reservation'] as $path) {
            $this->get("{$path}?lang=th")->assertOk()->assertSee('<html lang="th">', false);
            $this->get("{$path}?lang=zh")->assertOk()->assertSee('<html lang="zh-TW">', false);
        }

        $this->get('/demo/spaces?lang=th')->assertSee('฿76,000', false)->assertSee('ออโรร่า ฮอลล์');
        $this->get('/demo/spaces?lang=zh')->assertSee('NT$72,000', false)->assertSee('極光大廳');
    }

    public function test_the_opening_screen_and_language_switcher_list_all_five_languages(): void
    {
        $this->get('/demo/spaces?lang=en')->assertOk()
            ->assertSee('?lang=th', false)->assertSee('?lang=zh', false)
            ->assertSee('ภาษาไทย')->assertSee('繁體中文');

        $this->get('/?lang=th')->assertOk()->assertSee('<html lang="th">', false);
        $this->get('/?lang=zh')->assertOk()->assertSee('<html lang="zh-TW">', false);
    }

    public function test_the_planner_widget_is_translated_and_priced_in_the_page_currency(): void
    {
        $this->get('/demo?lang=th')->assertOk()->assertSee('data-currency="THB"', false)->assertSee('ผู้วางแผนงาน');
        $this->get('/demo?lang=zh')->assertOk()->assertSee('data-currency="TWD"', false)->assertSee('活動規劃師');
    }

    public function test_the_ai_replies_in_the_language_the_guest_writes_in(): void
    {
        $guard = new ContentGuard;

        $this->assertSame('th', $guard->detectLocale('อยากดูพื้นที่จัดงานค่ะ', 'en'));
        $this->assertSame('zh', $guard->detectLocale('我想看看活動空間', 'en'));
        $this->assertSame('zh', $guard->detectLocale('請問有哪些選擇？請告訴我名稱。', 'en'), 'Taiwanese text ending in 。 is not Japanese.');
        $this->assertSame('ja', $guard->detectLocale('部屋はありますか。', 'en'));
        $this->assertSame('ja', $guard->detectLocale('イベントスペースを見たいです', 'en'));
    }

    public function test_thai_and_taiwan_dollar_rates_come_from_the_feeds(): void
    {
        $fx = new CurrencyConverter;

        $this->assertSame('THB', $fx->currencyFor($this->venue, 'th'));
        $this->assertSame('TWD', $fx->currencyFor($this->venue, 'zh'));
        $this->assertSame('฿76,000', $fx->display(40000000, $this->venue, 'THB'));
        $this->assertSame('NT$72,000', $fx->display(40000000, $this->venue, 'TWD'));
    }

    public function test_the_quote_and_the_booking_use_the_thai_and_taiwan_currencies(): void
    {
        $this->postJson('/demo/reservation/quote', $this->event('th'))->assertOk()->assertJson(['currency' => 'THB', 'grand_total' => 76000]);
        $this->postJson('/demo/reservation/quote', $this->event('zh'))->assertOk()->assertJson(['currency' => 'TWD', 'grand_total' => 72000]);

        $this->postJson('/demo/reservation', $this->event('zh', ['guest_name' => 'Mei', 'contact_type' => 'email', 'contact_value' => 'mei@example.test']))->assertCreated();
        $booking = Booking::firstOrFail();
        $this->assertSame('TWD', $booking->currency);
        $this->assertEquals(72000, $booking->total_price);
    }

    public function test_validation_messages_are_translated(): void
    {
        $this->postJson('/demo/reservation/quote', ['locale' => 'th'])->assertStatus(422);
        $this->postJson('/demo/reservation/quote', $this->event('zh', ['space_slug' => 'nope']))->assertStatus(422)->assertJsonPath('errors.space_slug.0', '請選擇一個空間。');
    }

    public function test_the_admin_can_choose_thai_or_taiwan_chinese_and_write_their_descriptions(): void
    {
        $owner = User::factory()->create();
        $this->venue->users()->attach($owner->id, ['role' => 'owner', 'status' => 'active']);

        foreach (['th' => 'คำอธิบาย', 'zh' => '說明'] as $code => $text) {
            $this->actingAs($owner)->put(route('admin.settings.update'), [
                'name' => 'Demo', 'description' => 'x', 'translations' => [$code => ['description' => $text]],
                'timezone' => 'Asia/Makassar', 'default_locale' => $code, 'weekday_discount_percent' => 5, 'multiday_discount_percent' => 10,
                'public_status' => 'published', 'load_in_time' => '06:00', 'curfew_time' => '22:30',
            ])->assertSessionHasNoErrors();

            $venue = $this->venue->fresh();
            $this->assertSame($code, $venue->default_locale);
            $this->assertSame($text, $venue->translations[$code]['description']);
        }
    }
}

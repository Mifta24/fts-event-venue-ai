<?php

namespace Database\Seeders;

use App\Models\Space;
use App\Models\SpaceInventory;
use App\Models\User;
use App\Models\Venue;
use App\Models\VenueKnowledgeItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoVenueSeeder extends Seeder
{
    /** Events are booked months ahead, so the demo opens about half a year of dates. */
    private const INVENTORY_DAYS = 180;

    private const VENUE_NAME = 'Aurelia Event Hall';

    public function run(): void
    {
        $owner = User::firstOrCreate(
            ['email' => 'owner@ftsvenue.test'],
            [
                'name' => 'Owner',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        $description = [
            'id' => 'Venue acara seluas 1,2 hektare di kawasan Senayan, Jakarta Pusat, dengan ballroom tanpa pilar, paviliun kaca, taman, rooftop, dan ruang rapat. Tim event in-house mendampingi pernikahan, gala dinner, konferensi, dan acara perusahaan dari rapat 20 orang sampai perayaan 1.000 tamu.',
            'en' => 'A 1.2-hectare event venue in Senayan, Central Jakarta, with a pillar-free ballroom, a glass pavilion, a garden terrace, a rooftop and meeting rooms. An in-house events team looks after weddings, gala dinners, conferences and corporate events, from a 20-person meeting to a 1,000-guest celebration.',
            'ja' => 'ジャカルタ中心部スナヤンにある1.2ヘクタールのイベント会場。無柱のボールルーム、ガラスのパビリオン、ガーデンテラス、ルーフトップ、会議室を備えています。専任のイベントチームが、20名の会議から1,000名の祝宴まで、結婚式、ガラディナー、カンファレンス、企業イベントをサポートします。',
            'th' => 'พื้นที่จัดงานขนาด 1.2 เฮกตาร์ ย่านเสนายัน ใจกลางจาการ์ตา ประกอบด้วยบอลรูมไร้เสา พาวิลเลียนกระจก ลานสวน ดาดฟ้า และห้องประชุม ทีมงานอีเวนต์ประจำสถานที่ดูแลงานแต่งงาน งานกาลาดินเนอร์ งานประชุมสัมมนา และงานองค์กร ตั้งแต่การประชุม 20 คนไปจนถึงงานเฉลิมฉลอง 1,000 คน',
            'zh' => '位於雅加達市中心森那彥（Senayan）、佔地 1.2 公頃的活動場地，擁有無柱宴會廳、玻璃展亭、花園露台、屋頂空間與會議室。駐場活動團隊負責婚禮、晚宴、研討會與企業活動，從 20 人的會議到 1,000 位賓客的慶典皆能承辦。',
        ];

        $venue = Venue::updateOrCreate(
            ['name' => self::VENUE_NAME],
            [
                'slug' => Venue::where('name', self::VENUE_NAME)->value('slug') ?? Venue::generateUniqueSlug(self::VENUE_NAME),
                'description' => $description['id'],
                'translations' => collect($description)->map(fn (string $text) => ['description' => $text])->all(),
                'address' => 'Jl. Asia Afrika No. 18, Gelora',
                'city' => 'Jakarta Pusat',
                'country' => 'Indonesia',
                'latitude' => -6.2185,
                'longitude' => 106.8036,
                'phone' => '+62 21 5098 7700',
                'whatsapp' => '6281234567890',
                'email' => 'events@ftsvenue.test',
                'timezone' => 'Asia/Jakarta',
                'currency' => 'IDR',
                'default_locale' => 'id',
                'load_in_time' => '07:00',
                'curfew_time' => '23:00',
                'weekday_discount_percent' => 15,
                'multiday_discount_percent' => 10,
                'cover_path' => 'https://images.unsplash.com/photo-1549895058-36748fa6c6a7?auto=format&fit=crop&w=1920&q=80',
                'public_status' => 'published',
            ]
        );

        $venue->users()->syncWithoutDetaching([
            $owner->id => ['role' => 'owner', 'status' => 'active'],
        ]);

        $sort = 0;
        foreach ($this->spaceDefinitions() as $definition) {
            $images = $definition['images'];
            $totalRooms = $definition['total_units'];
            unset($definition['images'], $definition['total_units']);

            $space = $venue->spaces()->updateOrCreate(
                ['slug' => $definition['slug']],
                [...$definition, 'sort_order' => $sort++, 'is_active' => true]
            );

            $space->images()->delete();
            foreach ($images as $imageSort => $image) {
                $space->images()->create([
                    'image_url' => $image['url'],
                    'tags' => $image['tags'],
                    'alt_text' => $image['alt'],
                    'sort_order' => $imageSort,
                ]);
            }

            $this->seedInventory($space, $totalRooms);
        }

        $this->seedKnowledgeBase($venue);

        $this->command?->info('Demo login: owner@ftsvenue.test — password: password');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function spaceDefinitions(): array
    {
        $photo = fn (string $id) => "https://images.unsplash.com/photo-{$id}?auto=format&fit=crop&w=1200&q=80";

        return [
            [
                'slug' => 'grand-ballroom',
                'name' => 'Grand Ballroom',
                'description' => 'Ballroom tanpa pilar dengan tiga chandelier kristal, panggung modular, dan lantai dansa. Pilihan utama untuk pernikahan besar dan gala dinner.',
                'translations' => [
                    'id' => ['name' => 'Grand Ballroom', 'description' => 'Ballroom tanpa pilar dengan tiga chandelier kristal, panggung modular, dan lantai dansa. Pilihan utama untuk pernikahan besar dan gala dinner.'],
                    'en' => ['name' => 'Grand Ballroom', 'description' => 'A pillar-free ballroom with three crystal chandeliers, a modular stage and a dance floor. The first choice for large weddings and gala dinners.'],
                    'ja' => ['name' => 'グランドボールルーム', 'description' => '3基のクリスタルシャンデリア、モジュール式ステージ、ダンスフロアを備えた無柱のボールルーム。大規模な結婚式やガラディナーに最適です。'],
                    'th' => ['name' => 'แกรนด์ บอลรูม', 'description' => 'บอลรูมไร้เสา พร้อมโคมไฟระย้าคริสตัล 3 ชุด เวทีโมดูลาร์ และลานเต้นรำ เหมาะที่สุดสำหรับงานแต่งงานขนาดใหญ่และงานกาลาดินเนอร์'],
                    'zh' => ['name' => '大宴會廳', 'description' => '無柱宴會廳，設有 3 盞水晶吊燈、模組化舞台與舞池，是大型婚禮與晚宴的首選。'],
                ],
                'space_type' => 'indoor',
                'size_sqm' => 900,
                'ceiling_height_m' => 8.0,
                'level_label' => 'Level 2',
                'layouts' => ['banquet' => 500, 'theatre' => 800, 'classroom' => 450, 'cocktail' => 1000],
                'av_included' => true,
                'catering_available' => true,
                'catering_price' => 385000,
                'base_price' => 85000000,
                'amenities' => ['stage', 'led_wall', 'sound_system', 'lighting_rig', 'dance_floor', 'bridal_suite', 'red_carpet', 'air_conditioning', 'wifi', 'generator'],
                'total_units' => 1,
                'images' => [
                    ['url' => $photo('1690812304029-bce8cef581f6'), 'tags' => ['chandelier', 'hall'], 'alt' => 'Grand Ballroom dengan chandelier kristal'],
                    ['url' => $photo('1666617710768-425d2d9088f8'), 'tags' => ['banquet', 'wedding'], 'alt' => 'Grand Ballroom dengan susunan banquet pernikahan'],
                    ['url' => $photo('1759477274116-e3cb02d2b9d8'), 'tags' => ['banquet', 'empty'], 'alt' => 'Grand Ballroom kosong dengan meja bundar'],
                ],
            ],
            [
                'slug' => 'crystal-pavilion',
                'name' => 'Crystal Pavilion',
                'description' => 'Paviliun kaca semi-terbuka di tepi taman, terang alami di siang hari dan berkilau dengan lampu festoon di malam hari. Cocok untuk akad, resepsi intim, dan peluncuran produk.',
                'translations' => [
                    'id' => ['name' => 'Crystal Pavilion', 'description' => 'Paviliun kaca semi-terbuka di tepi taman, terang alami di siang hari dan berkilau dengan lampu festoon di malam hari. Cocok untuk akad, resepsi intim, dan peluncuran produk.'],
                    'en' => ['name' => 'Crystal Pavilion', 'description' => 'A semi-outdoor glass pavilion at the edge of the garden, bright with daylight by day and glittering with festoon lights at night. Made for ceremonies, intimate receptions and product launches.'],
                    'ja' => ['name' => 'クリスタルパビリオン', 'description' => '庭園に面した半屋外のガラスパビリオン。昼は自然光があふれ、夜はフェストゥーンライトが輝きます。挙式、少人数のレセプション、製品発表会に。'],
                    'th' => ['name' => 'คริสตัล พาวิลเลียน', 'description' => 'พาวิลเลียนกระจกกึ่งกลางแจ้งริมสวน สว่างด้วยแสงธรรมชาติในเวลากลางวัน และระยิบระยับด้วยไฟประดับในยามค่ำ เหมาะสำหรับพิธี งานเลี้ยงรับรองขนาดเล็ก และงานเปิดตัวผลิตภัณฑ์'],
                    'zh' => ['name' => '水晶展亭', 'description' => '位於花園邊緣的半戶外玻璃展亭，白天採光明亮，夜晚點綴串燈閃耀。適合舉辦儀式、小型宴會與產品發表會。'],
                ],
                'space_type' => 'semi_outdoor',
                'size_sqm' => 450,
                'ceiling_height_m' => 6.5,
                'level_label' => 'Ground level',
                'layouts' => ['banquet' => 250, 'theatre' => 400, 'classroom' => 220, 'cocktail' => 500],
                'av_included' => true,
                'catering_available' => true,
                'catering_price' => 365000,
                'base_price' => 45000000,
                'amenities' => ['fairy_lights', 'sound_system', 'air_conditioning', 'rain_cover', 'garden_view', 'chiavari_chairs', 'round_tables'],
                'total_units' => 1,
                'images' => [
                    ['url' => $photo('1695128680283-35cd46428673'), 'tags' => ['pavilion', 'night'], 'alt' => 'Crystal Pavilion bercahaya di malam hari'],
                    ['url' => $photo('1695128881922-16fcb9dddcc3'), 'tags' => ['reception', 'night'], 'alt' => 'Resepsi di Crystal Pavilion'],
                    ['url' => $photo('1527359443443-84a48aec73d2'), 'tags' => ['ceremony', 'entrance'], 'alt' => 'Gazebo dan tirai di Crystal Pavilion'],
                ],
            ],
            [
                'slug' => 'garden-terrace',
                'name' => 'Garden Terrace',
                'description' => 'Teras taman terbuka dengan pohon-pohon tua, jalur pengantin, dan kolam refleksi. Ideal untuk pemberkatan di luar ruangan dan garden party saat sore hari.',
                'translations' => [
                    'id' => ['name' => 'Garden Terrace', 'description' => 'Teras taman terbuka dengan pohon-pohon tua, jalur pengantin, dan kolam refleksi. Ideal untuk pemberkatan di luar ruangan dan garden party saat sore hari.'],
                    'en' => ['name' => 'Garden Terrace', 'description' => 'An open garden terrace with mature trees, an aisle path and a reflecting pool. Ideal for outdoor ceremonies and late-afternoon garden parties.'],
                    'ja' => ['name' => 'ガーデンテラス', 'description' => '古木、バージンロード、リフレクティングプールのある開放的なガーデンテラス。屋外での挙式や夕方のガーデンパーティーに最適です。'],
                    'th' => ['name' => 'การ์เดน เทอร์เรซ', 'description' => 'ลานสวนเปิดโล่ง มีต้นไม้ใหญ่ ทางเดินพิธี และสระน้ำสะท้อนภาพ เหมาะสำหรับพิธีกลางแจ้งและงานปาร์ตี้ในสวนยามบ่ายแก่'],
                    'zh' => ['name' => '花園露台', 'description' => '開闊的花園露台，擁有老樹、儀式走道與倒影池，最適合戶外儀式與傍晚花園派對。'],
                ],
                'space_type' => 'outdoor',
                'size_sqm' => 600,
                'ceiling_height_m' => null,
                'level_label' => 'Ground level',
                'layouts' => ['banquet' => 300, 'theatre' => 450, 'cocktail' => 600],
                'av_included' => false,
                'catering_available' => true,
                'catering_price' => 345000,
                'base_price' => 38000000,
                'amenities' => ['garden_view', 'fairy_lights', 'chiavari_chairs', 'rain_cover', 'generator'],
                'total_units' => 1,
                'images' => [
                    ['url' => $photo('1523438885200-e635ba2c371e'), 'tags' => ['garden', 'gazebo'], 'alt' => 'Gazebo di Garden Terrace'],
                    ['url' => $photo('1607861884586-c7cfaed16290'), 'tags' => ['ceremony', 'aisle'], 'alt' => 'Jalur pengantin di Garden Terrace'],
                    ['url' => $photo('1670529776180-60e4132ab90c'), 'tags' => ['ceremony', 'decor'], 'alt' => 'Gerbang bunga dan kursi emas'],
                ],
            ],
            [
                'slug' => 'skyline-rooftop',
                'name' => 'Skyline Rooftop',
                'description' => 'Rooftop di lantai 12 dengan panorama kota, lounge, dan bar. Pas untuk cocktail party, pesta ulang tahun, dan jamuan perusahaan saat matahari terbenam.',
                'translations' => [
                    'id' => ['name' => 'Skyline Rooftop', 'description' => 'Rooftop di lantai 12 dengan panorama kota, lounge, dan bar. Pas untuk cocktail party, pesta ulang tahun, dan jamuan perusahaan saat matahari terbenam.'],
                    'en' => ['name' => 'Skyline Rooftop', 'description' => 'A 12th-floor rooftop with a city panorama, a lounge and a bar. Perfect for cocktail parties, birthdays and corporate receptions at sunset.'],
                    'ja' => ['name' => 'スカイラインルーフトップ', 'description' => '12階のルーフトップからは街のパノラマが一望できます。ラウンジとバー付き。カクテルパーティー、誕生日、夕暮れの企業レセプションに最適です。'],
                    'th' => ['name' => 'สกายไลน์ รูฟท็อป', 'description' => 'ดาดฟ้าชั้น 12 เปิดมุมมองเมืองแบบพาโนรามา พร้อมเลานจ์และบาร์ เหมาะสำหรับงานค็อกเทล งานวันเกิด และงานเลี้ยงรับรององค์กรยามพระอาทิตย์ตก'],
                    'zh' => ['name' => '天際線屋頂', 'description' => '位於 12 樓的屋頂空間，可俯瞰城市全景，設有交誼廳與吧台，很適合日落時分的雞尾酒會、生日派對與企業招待會。'],
                ],
                'space_type' => 'outdoor',
                'size_sqm' => 320,
                'ceiling_height_m' => null,
                'level_label' => 'Level 12',
                'layouts' => ['banquet' => 120, 'theatre' => 160, 'cocktail' => 250],
                'av_included' => true,
                'catering_available' => true,
                'catering_price' => 395000,
                'base_price' => 28000000,
                'amenities' => ['city_view', 'sound_system', 'lighting_rig', 'dance_floor', 'valet', 'security'],
                'total_units' => 1,
                'images' => [
                    ['url' => $photo('1752766074168-44afdbaaf390'), 'tags' => ['dinner', 'rooftop'], 'alt' => 'Meja makan malam di Skyline Rooftop'],
                    ['url' => $photo('1758272133693-d2124dbe00de'), 'tags' => ['party', 'view'], 'alt' => 'Pesta di Skyline Rooftop dengan pemandangan kota'],
                    ['url' => $photo('1752766074098-07192c3b60ba'), 'tags' => ['setup', 'welcome'], 'alt' => 'Penataan meja di Skyline Rooftop'],
                ],
            ],
            [
                'slug' => 'executive-suite',
                'name' => 'Executive Meeting Suite',
                'description' => 'Dua ruang rapat identik dengan layar interaktif, video conference, dan akses lounge. Untuk rapat direksi, pelatihan, dan workshop.',
                'translations' => [
                    'id' => ['name' => 'Executive Meeting Suite', 'description' => 'Dua ruang rapat identik dengan layar interaktif, video conference, dan akses lounge. Untuk rapat direksi, pelatihan, dan workshop.'],
                    'en' => ['name' => 'Executive Meeting Suite', 'description' => 'Two identical meeting rooms with interactive screens, video conferencing and lounge access. For board meetings, training sessions and workshops.'],
                    'ja' => ['name' => 'エグゼクティブミーティングスイート', 'description' => 'インタラクティブスクリーン、ビデオ会議設備、ラウンジを備えた同じ仕様の会議室が2室。役員会議、研修、ワークショップに。'],
                    'th' => ['name' => 'เอ็กเซกคิวทีฟ มีตติ้ง สวีท', 'description' => 'ห้องประชุมเหมือนกัน 2 ห้อง พร้อมจอแบบโต้ตอบ ระบบประชุมทางวิดีโอ และสิทธิ์เข้าใช้เลานจ์ เหมาะสำหรับการประชุมคณะกรรมการ การฝึกอบรม และเวิร์กช็อป'],
                    'zh' => ['name' => '行政會議套房', 'description' => '兩間規格相同的會議室，配備互動式螢幕、視訊會議設備，並可使用交誼廳。適合董事會議、教育訓練與工作坊。'],
                ],
                'space_type' => 'indoor',
                'size_sqm' => 80,
                'ceiling_height_m' => 3.2,
                'level_label' => 'Level 3',
                'layouts' => ['boardroom' => 24, 'classroom' => 40, 'theatre' => 60, 'cocktail' => 70],
                'av_included' => true,
                'catering_available' => true,
                'catering_price' => 215000,
                'base_price' => 7500000,
                'amenities' => ['video_conference', 'projector', 'whiteboard', 'wifi', 'air_conditioning'],
                'total_units' => 2,
                'images' => [
                    ['url' => $photo('1431540015161-0bf868a2d407'), 'tags' => ['boardroom'], 'alt' => 'Ruang rapat dengan meja oval'],
                    ['url' => $photo('1517502884422-41eaead166d4'), 'tags' => ['boardroom', 'table'], 'alt' => 'Meja rapat kayu'],
                    ['url' => $photo('1573167507387-6b4b98cb7c13'), 'tags' => ['meeting'], 'alt' => 'Rapat di Executive Meeting Suite'],
                ],
            ],
        ];
    }

    /**
     * Opens inventory with weekend rates a fifth higher, and books a
     * deterministic share of days so the demo calendar shows real gaps.
     */
    private function seedInventory(Space $space, int $totalRooms): void
    {
        $start = now()->startOfDay();

        for ($i = 0; $i < self::INVENTORY_DAYS; $i++) {
            $date = $start->copy()->addDays($i);
            $weekend = $date->isFriday() || $date->isSaturday() || $date->isSunday();

            $price = $weekend ? (float) $space->base_price * 1.2 : (float) $space->base_price;

            $fullyBooked = $weekend
                ? ($i + $space->id) % 4 === 0
                : ($i * 5 + $space->id * 3) % 13 === 0;

            // Match on the same value the date cast stores, so re-seeding
            // updates the existing day instead of colliding with it.
            SpaceInventory::updateOrCreate(
                ['space_id' => $space->id, 'event_date' => $date],
                [
                    'total_units' => $totalRooms,
                    'booked_units' => $fullyBooked ? $totalRooms : 0,
                    'price' => round($price, -3),
                ]
            );
        }
    }

    private function seedKnowledgeBase(Venue $venue): void
    {
        $photo = fn (string $id) => "https://images.unsplash.com/photo-{$id}?auto=format&fit=crop&w=800&q=80";

        $items = [
            [
                'category' => VenueKnowledgeItem::CATEGORY_GENERAL,
                'title' => 'Tentang Aurelia Event Hall',
                'body' => 'Aurelia Event Hall adalah venue acara di Senayan, Jakarta Pusat, dengan lima ruang: Grand Ballroom (hingga 1.000 tamu), Crystal Pavilion, Garden Terrace, Skyline Rooftop, dan Executive Meeting Suite. Tim event in-house kami mendampingi Anda dari kunjungan lokasi sampai pembongkaran akhir.',
                'translations' => [
                    'en' => ['title' => 'About Aurelia Event Hall', 'body' => 'Aurelia Event Hall is an event venue in Senayan, Central Jakarta, with five spaces: the Grand Ballroom (up to 1,000 guests), the Crystal Pavilion, the Garden Terrace, the Skyline Rooftop and the Executive Meeting Suite. Our in-house events team supports you from the site visit to the final load-out.'],
                    'ja' => ['title' => 'アウレリア イベントホールについて', 'body' => 'アウレリア イベントホールは、ジャカルタ中心部スナヤンのイベント会場です。グランドボールルーム（最大1,000名）、クリスタルパビリオン、ガーデンテラス、スカイラインルーフトップ、エグゼクティブミーティングスイートの5つのスペースがあります。専任のイベントチームが下見から撤収まで伴走します。'],
                    'th' => ['title' => 'เกี่ยวกับ Aurelia Event Hall', 'body' => 'Aurelia Event Hall เป็นสถานที่จัดงานในย่านเสนายัน ใจกลางจาการ์ตา มี 5 พื้นที่ ได้แก่ แกรนด์ บอลรูม (รองรับได้สูงสุด 1,000 คน) คริสตัล พาวิลเลียน การ์เดน เทอร์เรซ สกายไลน์ รูฟท็อป และเอ็กเซกคิวทีฟ มีตติ้ง สวีท ทีมงานอีเวนต์ประจำสถานที่ดูแลคุณตั้งแต่การดูสถานที่จริงไปจนถึงการรื้อถอนหลังงาน'],
                    'zh' => ['title' => '關於 Aurelia Event Hall', 'body' => 'Aurelia Event Hall 位於雅加達市中心森那彥，共有五個空間：大宴會廳（最多 1,000 位賓客）、水晶展亭、花園露台、天際線屋頂與行政會議套房。我們的駐場活動團隊從場勘到最後撤場，全程陪伴您。'],
                ],
                'tags' => ['overview', 'introduction', 'event venue'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_POLICIES,
                'title' => 'Load-in, jam acara, dan jam malam',
                'body' => 'Load-in dan dekorasi dimulai pukul 07:00 pada hari acara; untuk dekorasi besar, load-in sehari sebelumnya bisa dipesan dengan tarif 30% dari harga sewa. Setiap acara harus selesai pukul 23:00 dan pembongkaran paling lambat pukul 01:00. Musik live dan sound system di ruang terbuka dihentikan pukul 22:00.',
                'translations' => [
                    'en' => ['title' => 'Load-in, event hours and curfew', 'body' => 'Load-in and decoration start at 7:00 AM on the event day; for large decoration, load-in the day before can be booked at 30% of the rental rate. Every event must finish by 11:00 PM and load-out by 1:00 AM at the latest. Live music and sound systems in the open-air spaces stop at 10:00 PM.'],
                    'ja' => ['title' => '搬入・開催時間・終了時刻', 'body' => '搬入と装飾は当日の7:00から可能です。大規模な装飾の場合は、前日搬入を会場料金の30%でご予約いただけます。イベントは23:00まで、撤収は遅くとも深夜1:00までに終了してください。屋外スペースでの生演奏と音響は22:00に停止します。'],
                    'th' => ['title' => 'เวลาเข้าติดตั้ง เวลาจัดงาน และเคอร์ฟิว', 'body' => 'การเข้าติดตั้งและตกแต่งเริ่มเวลา 07:00 น. ของวันงาน หากเป็นงานตกแต่งขนาดใหญ่ สามารถจองเข้าติดตั้งล่วงหน้า 1 วันได้ในอัตรา 30% ของค่าเช่า งานทุกงานต้องจบภายในเวลา 23:00 น. และรื้อถอนให้เสร็จภายในเวลา 01:00 น. อย่างช้าที่สุด ดนตรีสดและระบบเสียงในพื้นที่กลางแจ้งต้องหยุดเวลา 22:00 น.'],
                    'zh' => ['title' => '進場時間、活動時段與宵禁', 'body' => '活動當天 07:00 起可進場佈置；大型佈置可預訂前一天進場，費用為場租的 30%。所有活動須於 23:00 前結束，最晚於 01:00 前完成撤場。戶外空間的現場音樂與音響設備於 22:00 停止。'],
                ],
                'tags' => ['load-in', 'curfew', 'jam malam', 'decoration', 'dekorasi', 'load-out', 'hours'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_POLICIES,
                'title' => 'Uang muka, pembayaran, dan pembatalan',
                'body' => 'Tanggal ditahan setelah uang muka 30% dibayarkan dalam 7 hari sejak konfirmasi tim event; pelunasan paling lambat 14 hari sebelum acara. Pembatalan lebih dari 90 hari sebelum acara dikembalikan 70% dari uang muka; 30–90 hari sebelum acara uang muka tidak dikembalikan tetapi bisa dijadwalkan ulang satu kali dalam 12 bulan.',
                'translations' => [
                    'en' => ['title' => 'Deposit, payment and cancellation', 'body' => 'Your date is held once a 30% deposit is paid within 7 days of the events team confirming; the balance is due 14 days before the event. Cancellations more than 90 days before the event get 70% of the deposit back; between 30 and 90 days the deposit is not refunded but can be rescheduled once within 12 months.'],
                    'ja' => ['title' => '手付金・お支払い・キャンセル', 'body' => 'イベントチームの確認から7日以内に30%の手付金をお支払いいただくと、日程が確保されます。残金はイベントの14日前までにお支払いください。90日より前のキャンセルは手付金の70%を返金、30〜90日前は返金不可ですが、12か月以内に1回に限り日程変更が可能です。'],
                    'th' => ['title' => 'เงินมัดจำ การชำระเงิน และการยกเลิก', 'body' => 'วันที่ของคุณจะถูกกันไว้เมื่อชำระเงินมัดจำ 30% ภายใน 7 วันหลังทีมงานอีเวนต์ยืนยัน และต้องชำระส่วนที่เหลือก่อนวันงาน 14 วัน หากยกเลิกก่อนวันงานมากกว่า 90 วัน จะได้รับเงินมัดจำคืน 70% หากยกเลิกในช่วง 30 ถึง 90 วันก่อนวันงาน จะไม่คืนเงินมัดจำ แต่สามารถเลื่อนวันจัดงานได้ 1 ครั้งภายใน 12 เดือน'],
                    'zh' => ['title' => '訂金、付款與取消', 'body' => '活動團隊確認後 7 天內支付 30% 訂金，即可保留您的日期；尾款須於活動前 14 天付清。活動前超過 90 天取消，可退還 70% 訂金；活動前 30 至 90 天內取消，訂金不予退還，但可於 12 個月內改期一次。'],
                ],
                'tags' => ['deposit', 'uang muka', 'payment', 'pembayaran', 'cancellation', 'pembatalan', 'refund'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_POLICIES,
                'title' => 'Dekorasi, vendor luar, dan aturan suara',
                'body' => 'Dekorator, florist, dan fotografer luar boleh bekerja di venue dengan menyerahkan daftar vendor 7 hari sebelumnya dan asuransi tanggung gugat. Dilarang memaku atau menempel pada dinding dan chandelier; gunakan rangka yang disediakan tim kami. Konfeti, kembang api dalam ruangan, dan api terbuka tidak diperbolehkan.',
                'translations' => [
                    'en' => ['title' => 'Decoration, outside vendors and noise rules', 'body' => 'Outside decorators, florists and photographers are welcome to work at the venue with a vendor list sent 7 days ahead and liability insurance. Nails and adhesives on walls and chandeliers are not allowed; use the rigging provided by our team. Confetti, indoor fireworks and open flames are not permitted.'],
                    'ja' => ['title' => '装飾・外部業者・音量ルール', 'body' => '外部の装飾業者、フローリスト、カメラマンは、7日前までの業者リストと賠償責任保険のご提出で入場できます。壁やシャンデリアへの釘打ち・接着は禁止で、当会場のリギングをご利用ください。紙吹雪、屋内の花火、裸火は使用できません。'],
                    'th' => ['title' => 'การตกแต่ง ผู้ให้บริการภายนอก และกฎเรื่องเสียง', 'body' => 'ยินดีให้นักตกแต่ง ร้านดอกไม้ และช่างภาพจากภายนอกเข้าทำงานในสถานที่ โดยต้องส่งรายชื่อผู้ให้บริการล่วงหน้า 7 วัน และมีประกันความรับผิด ไม่อนุญาตให้ใช้ตะปูและกาวบนผนังและโคมระย้า โปรดใช้อุปกรณ์แขวนที่ทีมงานของเราจัดเตรียมไว้ ไม่อนุญาตให้ใช้กระดาษคอนเฟตติ ดอกไม้ไฟในอาคาร และเปลวไฟ'],
                    'zh' => ['title' => '佈置、外部廠商與噪音規定', 'body' => '歡迎外部佈置師、花藝師與攝影師進場作業，但須於 7 天前提供廠商名單並投保責任險。牆面與水晶吊燈不得使用釘子或黏膠，請使用我們團隊提供的吊掛設備。不得使用彩紙花、室內煙火與明火。'],
                ],
                'tags' => ['decoration', 'dekorasi', 'vendor', 'florist', 'photographer', 'fotografer', 'outside', 'confetti', 'noise'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_FACILITIES,
                'title' => 'Panggung, sound, dan lighting',
                'image_url' => $photo('1576514129883-2f1d47a65da6'),
                'body' => 'Grand Ballroom dilengkapi panggung modular 12 × 6 m, video wall LED, sound system line-array, dan rig pencahayaan dengan operator teknis. Crystal Pavilion, Skyline Rooftop, dan Executive Meeting Suite sudah termasuk sound system dasar; Garden Terrace dapat disewa dengan paket sound tambahan.',
                'translations' => [
                    'en' => ['title' => 'Stage, sound and lighting', 'body' => 'The Grand Ballroom comes with a 12 × 6 m modular stage, an LED video wall, a line-array sound system and a lighting rig with a technical operator. The Crystal Pavilion, Skyline Rooftop and Executive Meeting Suite include a basic sound system; the Garden Terrace can add a sound package.'],
                    'ja' => ['title' => 'ステージ・音響・照明', 'body' => 'グランドボールルームには、12×6mのモジュール式ステージ、LEDビデオウォール、ラインアレイ音響、技術オペレーター付きの照明設備が備わっています。クリスタルパビリオン、スカイラインルーフトップ、エグゼクティブミーティングスイートには基本音響が含まれ、ガーデンテラスは音響パッケージを追加できます。'],
                    'th' => ['title' => 'เวที ระบบเสียง และไฟ', 'body' => 'แกรนด์ บอลรูม มาพร้อมเวทีโมดูลาร์ขนาด 12 × 6 ม. ผนังจอวิดีโอ LED ระบบเสียงไลน์อาร์เรย์ และชุดไฟพร้อมช่างเทคนิคผู้ควบคุม ส่วนคริสตัล พาวิลเลียน สกายไลน์ รูฟท็อป และเอ็กเซกคิวทีฟ มีตติ้ง สวีท มีระบบเสียงพื้นฐานรวมอยู่แล้ว และการ์เดน เทอร์เรซ สามารถเพิ่มแพ็กเกจระบบเสียงได้'],
                    'zh' => ['title' => '舞台、音響與燈光', 'body' => '大宴會廳配備 12 × 6 公尺的模組化舞台、LED 影像牆、線陣列音響系統，以及附技術人員操作的燈光架。水晶展亭、天際線屋頂與行政會議套房均含基本音響系統；花園露台可加購音響方案。'],
                ],
                'tags' => ['stage', 'panggung', 'sound', 'audio', 'lighting', 'led', 'av'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_FACILITIES,
                'title' => 'Bridal suite dan green room',
                'image_url' => $photo('1741311178735-e65b6e9048b7'),
                'body' => 'Bridal suite 60 m² di lantai 2 dengan ruang rias, kamar mandi, dan sofa untuk 10 orang tersedia gratis pada hari pernikahan di Grand Ballroom atau Crystal Pavilion. Dua green room untuk pengisi acara dan VIP ada di dekat panggung dan bisa dipakai di semua acara.',
                'translations' => [
                    'en' => ['title' => 'Bridal suite and green rooms', 'body' => 'A 60 m² bridal suite on level 2, with a make-up area, bathroom and seating for 10, is free on the day of a wedding in the Grand Ballroom or the Crystal Pavilion. Two green rooms for performers and VIPs sit near the stage and can be used for any event.'],
                    'ja' => ['title' => 'ブライズルームと控室', 'body' => '2階の60m²のブライズルーム（メイク用スペース、バスルーム、10名分のソファ付き）は、グランドボールルームまたはクリスタルパビリオンでの結婚式当日は無料でご利用いただけます。出演者やVIP用の控室2室がステージ近くにあり、すべてのイベントでご利用いただけます。'],
                    'th' => ['title' => 'ห้องเจ้าสาวและห้องพักนักแสดง', 'body' => 'ห้องเจ้าสาวขนาด 60 ตร.ม. ที่ชั้น 2 พร้อมมุมแต่งหน้า ห้องน้ำ และที่นั่ง 10 ที่ ใช้ได้ฟรีในวันจัดงานแต่งงานที่แกรนด์ บอลรูม หรือคริสตัล พาวิลเลียน นอกจากนี้ยังมีห้องพักนักแสดงและแขก VIP 2 ห้องใกล้เวที ซึ่งใช้ได้กับงานทุกประเภท'],
                    'zh' => ['title' => '新娘休息室與藝人休息室', 'body' => '2 樓設有 60 平方公尺的新娘休息室，附化妝區、浴室與 10 人座位；在大宴會廳或水晶展亭舉辦婚禮當天免費使用。另有兩間供表演者與貴賓使用的休息室，位於舞台附近，任何活動皆可使用。'],
                ],
                'tags' => ['bridal', 'pengantin', 'green room', 'vip', 'dressing'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_FACILITIES,
                'title' => 'Listrik, genset, dan Wi-Fi',
                'image_url' => $photo('1471877325906-aee7c2240b5f'),
                'body' => 'Seluruh venue didukung genset cadangan sehingga acara tidak terhenti saat listrik padam. Daya tambahan untuk pameran atau panggung besar bisa dipesan dengan tarif per kVA. Wi-Fi fiber 1 Gbps tersedia gratis di semua ruang, dan jaringan khusus acara bisa disiapkan oleh tim teknis.',
                'translations' => [
                    'en' => ['title' => 'Power, generator and Wi-Fi', 'body' => 'The whole venue is backed by a standby generator so an event never stops in a blackout. Extra power for exhibitions or large stages can be ordered per kVA. 1 Gbps fibre Wi-Fi is free in every space, and a dedicated event network can be set up by our technical team.'],
                    'ja' => ['title' => '電源・発電機・Wi-Fi', 'body' => '会場全体が非常用発電機でバックアップされており、停電でもイベントが止まりません。展示会や大型ステージ向けの追加電源はkVA単位でご注文いただけます。1Gbpsの光Wi-Fiは全スペースで無料、イベント専用ネットワークも技術チームが構築できます。'],
                    'th' => ['title' => 'ไฟฟ้า เครื่องปั่นไฟ และ Wi-Fi', 'body' => 'ทั้งสถานที่มีเครื่องปั่นไฟสำรอง งานจึงไม่สะดุดแม้ไฟดับ สามารถสั่งกำลังไฟเพิ่มสำหรับงานนิทรรศการหรือเวทีขนาดใหญ่ได้ตามจำนวน kVA Wi-Fi ไฟเบอร์ 1 Gbps ใช้ได้ฟรีในทุกพื้นที่ และทีมช่างเทคนิคของเราสามารถตั้งเครือข่ายเฉพาะสำหรับงานได้'],
                    'zh' => ['title' => '電力、發電機與 Wi-Fi', 'body' => '整個場地均有備用發電機，即使停電活動也不會中斷。展覽或大型舞台所需的額外電力可依 kVA 加購。每個空間皆提供免費的 1 Gbps 光纖 Wi-Fi，我們的技術團隊也可為活動架設專用網路。'],
                ],
                'tags' => ['power', 'listrik', 'generator', 'genset', 'wifi', 'wi-fi', 'internet'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_CATERING,
                'title' => 'Katering in-house',
                'image_url' => $photo('1555244162-803834f70033'),
                'body' => 'Dapur katering kami menyajikan menu prasmanan dan plated dengan halal certified. Harga katering dihitung per tamu per hari acara dan sudah ada di penawaran Anda; menu tasting untuk 4 orang gratis bagi acara di atas 150 tamu. Minuman beralkohol disajikan hanya oleh bartender kami di area yang berizin.',
                'translations' => [
                    'en' => ['title' => 'In-house catering', 'body' => 'Our halal-certified catering kitchen serves buffet and plated menus. Catering is priced per guest per event day and is already part of your quote; a tasting for 4 is free for events above 150 guests. Alcoholic drinks are served only by our bartenders in licensed areas.'],
                    'ja' => ['title' => '館内ケータリング', 'body' => 'ハラール認証のケータリングキッチンで、ビュッフェとプレートのメニューをご提供します。料金は1名・1日あたりで、見積もりに含まれます。150名を超えるイベントでは4名分の試食が無料です。アルコール類は、許可されたエリアで当店のバーテンダーのみがご提供します。'],
                    'th' => ['title' => 'บริการจัดเลี้ยงภายในสถานที่', 'body' => 'ครัวจัดเลี้ยงของเราได้รับรองฮาลาล มีทั้งเมนูบุฟเฟต์และเมนูเสิร์ฟเป็นจาน ค่าจัดเลี้ยงคิดต่อแขกหนึ่งท่านต่อวันงาน และรวมอยู่ในใบเสนอราคาของคุณแล้ว งานที่มีแขกมากกว่า 150 คน ได้รับสิทธิ์ชิมอาหารสำหรับ 4 ท่านฟรี เครื่องดื่มแอลกอฮอล์เสิร์ฟโดยบาร์เทนเดอร์ของเราในพื้นที่ที่ได้รับอนุญาตเท่านั้น'],
                    'zh' => ['title' => '場內餐飲服務', 'body' => '我們的餐飲廚房通過清真認證，提供自助餐與套餐菜單。餐飲費用依每位賓客、每個活動日計價，已包含在您的報價中；賓客超過 150 人的活動，可免費安排 4 人試吃。含酒精飲料僅限於持有許可的區域，由我們的調酒師供應。'],
                ],
                'tags' => ['catering', 'katering', 'menu', 'halal', 'buffet', 'prasmanan', 'alcohol', 'tasting'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_CATERING,
                'title' => 'Katering luar dan corkage',
                'image_url' => $photo('1519167758481-83f550bb49b3'),
                'body' => 'Katering luar diperbolehkan hanya di Garden Terrace dan Executive Meeting Suite dengan biaya fasilitas dapur sebesar Rp15.000.000 per hari. Untuk ruang lain wajib memakai katering in-house. Kue pengantin, kue ulang tahun, dan minuman dari luar dikenai corkage Rp150.000 per botol atau Rp25.000 per slice.',
                'translations' => [
                    'en' => ['title' => 'Outside caterers and corkage', 'body' => 'Outside caterers are allowed only in the Garden Terrace and the Executive Meeting Suite, with a kitchen facility fee of IDR 15,000,000 per day. Other spaces must use in-house catering. Outside wedding or birthday cakes and drinks carry a corkage fee of IDR 150,000 per bottle or IDR 25,000 per slice.'],
                    'ja' => ['title' => '外部ケータリングと持ち込み料', 'body' => '外部ケータリングは、ガーデンテラスとエグゼクティブミーティングスイートのみ、キッチン使用料1日1,500万ルピアで可能です。その他のスペースは館内ケータリングのご利用が必須です。ウェディングケーキやバースデーケーキ、飲料の持ち込みは、1本15万ルピアまたは1カット2.5万ルピアの持ち込み料がかかります。'],
                    'th' => ['title' => 'ผู้จัดเลี้ยงภายนอกและค่าธรรมเนียมนำเข้า', 'body' => 'อนุญาตให้ใช้ผู้จัดเลี้ยงภายนอกเฉพาะที่การ์เดน เทอร์เรซ และเอ็กเซกคิวทีฟ มีตติ้ง สวีท โดยมีค่าธรรมเนียมการใช้ครัว IDR 15,000,000 ต่อวัน พื้นที่อื่นต้องใช้บริการจัดเลี้ยงภายในสถานที่ เค้กแต่งงานหรือเค้กวันเกิดและเครื่องดื่มที่นำมาจากภายนอกมีค่าธรรมเนียมนำเข้า IDR 150,000 ต่อขวด หรือ IDR 25,000 ต่อชิ้น'],
                    'zh' => ['title' => '外部餐飲業者與開瓶費', 'body' => '外部餐飲業者僅限於花園露台與行政會議套房，須支付每日 IDR 15,000,000 的廚房設施費；其他空間須使用場內餐飲。外帶的婚禮或生日蛋糕與飲品，須收取開瓶費或切蛋糕費：每瓶 IDR 150,000，或每片 IDR 25,000。'],
                ],
                'tags' => ['outside caterer', 'katering luar', 'corkage', 'cake', 'kue', 'external'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_TRANSPORT,
                'title' => 'Parkir dan valet',
                'image_url' => $photo('1750810908078-a4729905bf4b'),
                'body' => 'Basement menampung 420 mobil dan area valet menangani kedatangan di drop-off utama. Acara di atas 300 tamu mendapat 150 slot parkir gratis dan petugas lalu lintas; slot tambahan Rp25.000 per mobil. Bus rombongan bisa menurunkan tamu di drop-off dan parkir di lahan sebelah.',
                'translations' => [
                    'en' => ['title' => 'Parking and valet', 'body' => 'The basement holds 420 cars and valet staff handle arrivals at the main drop-off. Events above 300 guests get 150 free parking slots and traffic marshals; extra slots are IDR 25,000 per car. Coach groups can drop guests at the drop-off and park on the adjoining lot.'],
                    'ja' => ['title' => '駐車場とバレーパーキング', 'body' => '地下駐車場は420台収容で、正面の車寄せではバレースタッフがご案内します。300名を超えるイベントでは150台分の駐車が無料で、交通整理スタッフも配置されます。追加は1台2.5万ルピアです。団体バスは車寄せで降車後、隣接の駐車場をご利用いただけます。'],
                    'th' => ['title' => 'ที่จอดรถและบริการวาเลต์', 'body' => 'ชั้นใต้ดินจอดรถได้ 420 คัน และมีพนักงานวาเลต์คอยดูแลที่จุดรับส่งด้านหน้า งานที่มีแขกมากกว่า 300 คน ได้รับที่จอดรถฟรี 150 ช่อง พร้อมเจ้าหน้าที่ดูแลจราจร ที่จอดเพิ่มคิด IDR 25,000 ต่อคัน กลุ่มที่มาด้วยรถบัสสามารถลงแขกที่จุดรับส่งและนำรถไปจอดที่ลานข้างเคียงได้'],
                    'zh' => ['title' => '停車與代客泊車', 'body' => '地下停車場可容納 420 輛車，主要下車處有代客泊車人員接待。賓客超過 300 人的活動可獲得 150 個免費停車位與交通引導人員；額外車位每輛 IDR 25,000。遊覽車團體可在下車處讓賓客下車，再將車輛停放於相鄰的停車場。'],
                ],
                'tags' => ['parking', 'parkir', 'valet', 'car', 'bus', 'drop-off'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_TRANSPORT,
                'title' => 'MRT, LRT, dan hotel terdekat',
                'image_url' => $photo('1587825140708-dfaf72ae4b04'),
                'body' => 'Stasiun MRT Istora Mandiri berjarak 6 menit jalan kaki dan Stasiun LRT Senayan 9 menit; Bandara Soekarno-Hatta sekitar 50 menit berkendara. Tiga hotel bintang 4–5 dalam radius 800 m menawarkan tarif blok untuk tamu acara, dan kami menyediakan shuttle gratis untuk acara di atas 200 tamu.',
                'translations' => [
                    'en' => ['title' => 'MRT, LRT and nearby hotels', 'body' => 'Istora Mandiri MRT station is a 6-minute walk and Senayan LRT station 9 minutes; Soekarno-Hatta Airport is about a 50-minute drive. Three 4–5 star hotels within 800 m offer block rates for event guests, and we provide a free shuttle for events above 200 guests.'],
                    'ja' => ['title' => 'MRT・LRTと周辺ホテル', 'body' => 'MRTイストラ・マンディリ駅まで徒歩6分、LRTスナヤン駅まで9分、スカルノ・ハッタ空港までは車で約50分です。800m圏内の4〜5つ星ホテル3軒がイベントゲスト向けのブロック料金をご用意しており、200名を超えるイベントでは無料シャトルを運行します。'],
                    'th' => ['title' => 'MRT, LRT และโรงแรมใกล้เคียง', 'body' => 'สถานี MRT Istora Mandiri เดินเท้า 6 นาที และสถานี LRT Senayan เดินเท้า 9 นาที สนามบินซูการ์โน-ฮัตตาอยู่ห่างโดยรถยนต์ประมาณ 50 นาที โรงแรมระดับ 4–5 ดาว 3 แห่งในระยะ 800 ม. มีอัตราพิเศษแบบกลุ่มสำหรับแขกของงาน และเรามีรถรับส่งฟรีสำหรับงานที่มีแขกมากกว่า 200 คน'],
                    'zh' => ['title' => '捷運、輕軌與附近飯店', 'body' => '步行 6 分鐘可抵達 Istora Mandiri 捷運站，9 分鐘可抵達 Senayan 輕軌站；前往蘇卡諾-哈達機場車程約 50 分鐘。800 公尺內有三家 4–5 星級飯店，提供活動賓客團體優惠價；賓客超過 200 人的活動，我們提供免費接駁車。'],
                ],
                'tags' => ['mrt', 'lrt', 'train', 'transit', 'hotel', 'airport', 'bandara', 'shuttle', 'accommodation'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_FAQ,
                'title' => 'Bagaimana jika hujan di acara outdoor?',
                'body' => 'Garden Terrace dan Skyline Rooftop menyediakan tenda cadangan dan pelindung hujan yang sudah termasuk dalam sewa. Keputusan memindahkan acara ke Crystal Pavilion atau Grand Ballroom dibuat 48 jam sebelumnya bersama tim event, selama ruang tersebut masih kosong pada tanggal yang sama.',
                'translations' => [
                    'en' => ['title' => 'What if it rains at an outdoor event?', 'body' => 'The Garden Terrace and Skyline Rooftop include a backup tent and rain cover in the rental. The decision to move to the Crystal Pavilion or Grand Ballroom is made 48 hours ahead with the events team, as long as that space is still free on the same date.'],
                    'ja' => ['title' => '屋外イベントが雨の場合は？', 'body' => 'ガーデンテラスとスカイラインルーフトップには、予備のテントと雨よけが利用料金に含まれています。クリスタルパビリオンまたはグランドボールルームへの変更は、同じ日に空きがある場合に限り、48時間前にイベントチームと決定します。'],
                    'th' => ['title' => 'ถ้าฝนตกในงานกลางแจ้งจะเป็นอย่างไร', 'body' => 'การ์เดน เทอร์เรซ และสกายไลน์ รูฟท็อป มีเต็นท์สำรองและที่กันฝนรวมอยู่ในค่าเช่าแล้ว การตัดสินใจย้ายไปที่คริสตัล พาวิลเลียน หรือแกรนด์ บอลรูม จะทำล่วงหน้า 48 ชั่วโมงร่วมกับทีมงานอีเวนต์ ตราบใดที่พื้นที่นั้นยังว่างในวันเดียวกัน'],
                    'zh' => ['title' => '戶外活動遇雨怎麼辦？', 'body' => '花園露台與天際線屋頂的場租已包含備用帳篷與防雨設備。是否改至水晶展亭或大宴會廳，須於 48 小時前與活動團隊決定，前提是該空間在同一天仍有空檔。'],
                ],
                'tags' => ['rain', 'hujan', 'outdoor', 'weather', 'backup', 'tent'],
            ],
            [
                'category' => VenueKnowledgeItem::CATEGORY_FAQ,
                'title' => 'Apakah bisa survei lokasi?',
                'body' => 'Survei lokasi gratis setiap hari pukul 10:00–17:00 dengan janji temu minimal 24 jam sebelumnya lewat tim event. Pada survei Anda bisa melihat semua ruang, mencicipi menu, dan membahas susunan ruang. Untuk acara di atas 300 tamu, kami sarankan survei kedua bersama dekorator Anda.',
                'translations' => [
                    'en' => ['title' => 'Can we visit the venue first?', 'body' => 'Site visits are free every day from 10:00 AM to 5:00 PM, by appointment at least 24 hours ahead through the events team. On a visit you can see every space, taste the menu and talk through your layout. For events above 300 guests we suggest a second visit with your decorator.'],
                    'ja' => ['title' => '事前に下見はできますか？', 'body' => '下見は毎日10:00〜17:00に無料で承ります。24時間前までにイベントチームへご予約ください。すべてのスペースのご見学、メニューの試食、レイアウトのご相談が可能です。300名を超えるイベントでは、装飾業者さまとの2回目の下見をおすすめします。'],
                    'th' => ['title' => 'เราขอเข้าดูสถานที่ก่อนได้ไหม', 'body' => 'เข้าชมสถานที่ได้ฟรีทุกวัน เวลา 10:00–17:00 น. โดยนัดหมายล่วงหน้าอย่างน้อย 24 ชั่วโมงผ่านทีมงานอีเวนต์ ระหว่างการเข้าชม คุณสามารถดูได้ทุกพื้นที่ ชิมเมนู และพูดคุยเรื่องการจัดผังงาน สำหรับงานที่มีแขกมากกว่า 300 คน เราแนะนำให้เข้าชมครั้งที่สองพร้อมผู้ตกแต่งของคุณ'],
                    'zh' => ['title' => '可以先參觀場地嗎？', 'body' => '每天 10:00 至 17:00 提供免費場勘，須至少提前 24 小時透過活動團隊預約。場勘時可參觀每個空間、試吃菜單，並討論您的佈置規劃。賓客超過 300 人的活動，建議與您的佈置師再安排第二次場勘。'],
                ],
                'tags' => ['site visit', 'survei', 'tour', 'visit', 'tasting', 'appointment'],
            ],
        ];

        $sort = 0;
        foreach ($items as $item) {
            $venue->knowledgeItems()->updateOrCreate(
                ['title' => $item['title']],
                [
                    'category' => $item['category'],
                    'body' => $item['body'],
                    'translations' => $item['translations'],
                    'tags' => $item['tags'],
                    'image_url' => $item['image_url'] ?? null,
                    'is_active' => true,
                    'sort_order' => $sort++,
                ]
            );
        }
    }
}

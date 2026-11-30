<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Services\CurrencyConverter;

/**
 * The few lines every guest email repeats about the event, in the guest's language.
 */
class GuestBookingSummary
{
    /**
     * @return list<string>
     */
    public static function lines(Booking $booking, string $locale): array
    {
        $booking->loadMissing(['venue', 'space']);

        $labels = match ($locale) {
            'ja' => ['予約番号', '会場', '開催日', 'イベント', '人数', '合計'],
            'th' => ['หมายเลขอ้างอิง', 'พื้นที่', 'วันที่จัดงาน', 'ประเภทงาน', 'จำนวนแขก', 'ยอดรวม'],
            'zh' => ['預約編號', '空間', '活動日期', '活動類型', '賓客人數', '總額'],
            'id' => ['Referensi', 'Ruang', 'Tanggal acara', 'Jenis acara', 'Tamu', 'Total'],
            default => ['Reference', 'Space', 'Event date', 'Event type', 'Guests', 'Total'],
        };

        $dateFormat = in_array($locale, ['ja', 'zh'], true) ? 'Y年n月j日' : 'j F Y';
        $format = fn ($date) => $date->locale($locale === 'zh' ? 'zh_TW' : $locale)->translatedFormat($dateFormat);
        $dates = $booking->days() === 1
            ? $format($booking->event_start)
            : $format($booking->event_start).' → '.$format($booking->event_end);

        return [
            "{$labels[0]}: {$booking->reference}",
            "{$labels[1]}: {$booking->space->translatedName($locale)}",
            "{$labels[2]}: {$dates}",
            "{$labels[3]}: ".self::eventTypeName($booking->event_type, $locale),
            "{$labels[4]}: {$booking->guests}",
            "{$labels[5]}: ".app(CurrencyConverter::class)->format((float) $booking->total_price, $booking->billedCurrency()),
        ];
    }

    /**
     * The guest-facing name of a coded event type.
     */
    public static function eventTypeName(string $type, string $locale): string
    {
        $names = [
            'en' => ['wedding' => 'Wedding', 'corporate' => 'Corporate event', 'conference' => 'Conference', 'gala' => 'Gala dinner', 'birthday' => 'Birthday party', 'exhibition' => 'Exhibition', 'social' => 'Social gathering'],
            'id' => ['wedding' => 'Pernikahan', 'corporate' => 'Acara perusahaan', 'conference' => 'Konferensi', 'gala' => 'Gala dinner', 'birthday' => 'Pesta ulang tahun', 'exhibition' => 'Pameran', 'social' => 'Acara sosial'],
            'th' => ['wedding' => 'งานแต่งงาน', 'corporate' => 'งานองค์กร', 'conference' => 'การประชุมสัมมนา', 'gala' => 'งานกาลาดินเนอร์', 'birthday' => 'งานเลี้ยงวันเกิด', 'exhibition' => 'งานนิทรรศการ', 'social' => 'งานสังสรรค์'],
            'zh' => ['wedding' => '婚禮', 'corporate' => '企業活動', 'conference' => '研討會', 'gala' => '晚宴', 'birthday' => '生日派對', 'exhibition' => '展覽', 'social' => '聚會'],
            'ja' => ['wedding' => '結婚式', 'corporate' => '企業イベント', 'conference' => 'カンファレンス', 'gala' => 'ガラディナー', 'birthday' => 'バースデーパーティー', 'exhibition' => '展示会', 'social' => '懇親会'],
        ];

        return $names[$locale][$type] ?? $names['en'][$type] ?? $type;
    }
}

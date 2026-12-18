<?php

namespace App\Services;

use App\Models\AppSetting;
use Carbon\Carbon;

class SeasonalThemeService
{
    public static function activeTheme(?Carbon $date = null): ?string
    {
        if (! AppSetting::isSeasonalDecorationsEnabled()) {
            return null;
        }

        $override = AppSetting::getValue('seasonal_theme_override', 'auto');
        if ($override && $override !== 'auto' && in_array($override, ['imlek', 'valentine', 'eid_fitri', 'eid_adha', 'halloween', 'christmas'], true)) {
            return $override;
        }

        return static::detectEventForDate($date ?? Carbon::now('Asia/Jakarta'));
    }

    public static function detectEventForDate(Carbon $date): ?string
    {
        $month = $date->month;
        $day = $date->day;
        $ymd = $date->toDateString();

        // Fixed annual Gregorian windows
        if ($month === 12) {
            return 'christmas';
        }
        if ($month === 2 && $day >= 12 && $day <= 15) {
            return 'valentine';
        }
        if ($month === 10 && $day >= 29 && $day <= 31) {
            return 'halloween';
        }

        // Lunar & Islamic calendar windows (2026 & 2027)
        $ranges = [
            'imlek' => [
                ['2026-02-16', '2026-02-19'],
                ['2027-02-05', '2027-02-08'],
            ],
            'eid_fitri' => [
                ['2026-03-20', '2026-03-26'],
                ['2027-03-09', '2027-03-15'],
            ],
            'eid_adha' => [
                ['2026-05-26', '2026-05-28'],
                ['2027-05-15', '2027-05-18'],
            ],
        ];

        foreach ($ranges as $theme => $windows) {
            foreach ($windows as [$start, $end]) {
                if ($ymd >= $start && $ymd <= $end) {
                    return $theme;
                }
            }
        }

        return null;
    }

    public static function meta(?string $theme): array
    {
        return match ($theme) {
            'christmas' => [
                'label' => 'Natal (Desember)',
                'logo_hat' => 'santa-hat',
                'login_top_right' => 'tree',
                'login_bottom_left' => 'snowman',
                'navbar_icons' => ['holly', 'bell'],
                'corner_icons' => ['snowman', 'gift'],
                'banner_icons' => ['reindeer', 'santa-hat', 'star'],
                'kpi_icons' => ['tree', 'gingerbread', 'bell', 'ornament'],
            ],
            'eid_fitri' => [
                'label' => 'Hari Raya Idul Fitri',
                'logo_hat' => 'ketupat',
                'login_top_right' => 'mosque',
                'login_bottom_left' => 'ketupat',
                'navbar_icons' => ['ketupat', 'crescent'],
                'corner_icons' => ['ketupat', 'bedug'],
                'banner_icons' => ['ketupat', 'mosque', 'star'],
                'kpi_icons' => ['ketupat', 'bedug', 'mosque', 'thr-envelope'],
            ],
            'eid_adha' => [
                'label' => 'Hari Raya Idul Adha',
                'logo_hat' => 'crescent',
                'login_top_right' => 'mosque',
                'login_bottom_left' => 'sheep',
                'navbar_icons' => ['crescent', 'sheep'],
                'corner_icons' => ['sheep', 'ketupat'],
                'banner_icons' => ['sheep', 'mosque', 'crescent'],
                'kpi_icons' => ['sheep', 'mosque', 'crescent', 'ketupat'],
            ],
            'imlek' => [
                'label' => 'Tahun Baru Imlek',
                'logo_hat' => 'angpao',
                'login_top_right' => 'lantern',
                'login_bottom_left' => 'dragon',
                'navbar_icons' => ['lantern', 'angpao'],
                'corner_icons' => ['dragon', 'ingot'],
                'banner_icons' => ['dragon', 'lantern', 'ingot'],
                'kpi_icons' => ['lantern', 'dragon', 'angpao', 'firecracker'],
            ],
            'valentine' => [
                'label' => "Valentine's Day",
                'logo_hat' => 'heart',
                'login_top_right' => 'rose',
                'login_bottom_left' => 'love-letter',
                'navbar_icons' => ['heart', 'rose'],
                'corner_icons' => ['love-letter', 'chocolate'],
                'banner_icons' => ['heart', 'rose', 'chocolate'],
                'kpi_icons' => ['heart', 'rose', 'love-letter', 'chocolate'],
            ],
            'halloween' => [
                'label' => 'Halloween',
                'logo_hat' => 'witch-hat',
                'login_top_right' => 'pumpkin',
                'login_bottom_left' => 'ghost',
                'navbar_icons' => ['pumpkin', 'bat'],
                'corner_icons' => ['ghost', 'candy'],
                'banner_icons' => ['pumpkin', 'ghost', 'bat'],
                'kpi_icons' => ['pumpkin', 'ghost', 'witch-hat', 'candy'],
            ],
            default => [],
        };
    }
}

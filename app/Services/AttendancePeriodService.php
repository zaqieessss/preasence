<?php

namespace App\Services;

use Carbon\Carbon;

class AttendancePeriodService
{
    /**
     * Determine the active billing/attendance period (26th prev month – 25th current month).
     *
     * @return array{month: int, year: int}
     */
    public static function defaultPeriod(?Carbon $reference = null): array
    {
        $ref = ($reference ?? Carbon::today())->copy();

        if ($ref->day >= 26) {
            $cycle = $ref->copy()->addMonthNoOverflow();

            return [
                'month' => $cycle->month,
                'year' => $cycle->year,
            ];
        }

        return [
            'month' => $ref->month,
            'year' => $ref->year,
        ];
    }

    /**
     * Resolve the start/end Carbon dates and display labels for a given period month & year.
     * Example: Desember 2026 => 26 Nov 2026 00:00:00 – 25 Des 2026 23:59:59.
     *
     * @return array{start: Carbon, end: Carbon, label: string, range_label: string}
     */
    public static function range(int $month, int $year): array
    {
        $anchor = Carbon::createFromDate($year, $month, 1);
        $start = $anchor->copy()->subMonthNoOverflow()->day(26)->startOfDay();
        $end = $anchor->copy()->day(25)->endOfDay();

        return [
            'start' => $start,
            'end' => $end,
            'label' => $anchor->translatedFormat('F Y'),
            'range_label' => $start->translatedFormat('d M Y').' – '.$end->translatedFormat('d M Y'),
        ];
    }
}

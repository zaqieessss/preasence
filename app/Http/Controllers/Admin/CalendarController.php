<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Holiday;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(Request $request): View
    {
        $month = max(1, min(12, (int) $request->get('month', now()->month)));
        $year = max(2020, min(2035, (int) $request->get('year', now()->year)));

        $currentMonth = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $gridStart = $currentMonth->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $currentMonth->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $entries = Holiday::whereBetween('date', [$gridStart->toDateString(), $gridEnd->toDateString()])
            ->get()
            ->keyBy(fn (Holiday $h) => $h->date->toDateString());

        $monthEntries = Holiday::whereBetween('date', [
            $currentMonth->toDateString(),
            $currentMonth->copy()->endOfMonth()->toDateString(),
        ])->orderBy('date')->get();

        $days = [];
        $cursor = $gridStart->copy();
        while ($cursor->lte($gridEnd)) {
            $dateStr = $cursor->toDateString();
            $entry = $entries->get($dateStr);
            $isWeekend = in_array($cursor->dayOfWeekIso, [6, 7], true);

            $days[] = [
                'date' => $cursor->copy(),
                'dateStr' => $dateStr,
                'inMonth' => $cursor->month === $month,
                'isToday' => $cursor->isToday(),
                'isWeekend' => $isWeekend,
                'entry' => $entry,
            ];

            $cursor->addDay();
        }

        $prevMonth = $currentMonth->copy()->subMonth();
        $nextMonth = $currentMonth->copy()->addMonth();

        return view('admin.calendar.index', compact(
            'currentMonth',
            'month',
            'year',
            'days',
            'monthEntries',
            'prevMonth',
            'nextMonth'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date'],
            'type' => ['required', 'in:holiday,workday'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $payload = [
            'type' => $validated['type'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ];

        $existing = Holiday::whereDate('date', $validated['date'])->first();
        if ($existing) {
            $existing->update($payload);
        } else {
            Holiday::create(array_merge(['date' => $validated['date']], $payload));
        }

        $dateObj = Carbon::parse($validated['date']);
        $label = $validated['type'] === 'holiday' ? 'Hari Libur' : 'Hari Kerja Penyesuaian';

        return redirect()
            ->route('admin.calendar.index', ['month' => $dateObj->month, 'year' => $dateObj->year])
            ->with('success', "{$label} pada ".$dateObj->translatedFormat('d F Y').' berhasil disimpan.');
    }

    public function destroy(Holiday $holiday): RedirectResponse
    {
        $dateObj = $holiday->date->copy();
        $holiday->delete();

        return redirect()
            ->route('admin.calendar.index', ['month' => $dateObj->month, 'year' => $dateObj->year])
            ->with('success', 'Penyesuaian tanggal '.$dateObj->translatedFormat('d F Y').' dihapus (kembali ke jadwal default).');
    }
}

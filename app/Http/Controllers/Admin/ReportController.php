<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $month = max(1, min(12, (int) $request->get('month', now()->month)));
        $year = max(2020, min(2035, (int) $request->get('year', now()->year)));
        $role = $request->get('role');
        $search = trim((string) $request->get('search', ''));

        $fullSummary = $this->buildMonthlySummary($month, $year, $role, $search);
        $totals = $this->buildTotals($fullSummary);

        $perPage = 15;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $summary = new LengthAwarePaginator(
            $fullSummary->forPage($currentPage, $perPage)->values(),
            $fullSummary->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view('admin.reports.index', compact(
            'summary',
            'totals',
            'month',
            'year',
            'role',
            'search'
        ));
    }

    public function printPreview(Request $request): View
    {
        $month = max(1, min(12, (int) $request->get('month', now()->month)));
        $year = max(2020, min(2035, (int) $request->get('year', now()->year)));
        $role = $request->get('role');
        $search = trim((string) $request->get('search', ''));

        $summary = $this->buildMonthlySummary($month, $year, $role, $search);
        $totals = $this->buildTotals($summary);
        $periodLabel = Carbon::createFromDate($year, $month, 1)->translatedFormat('F Y');
        $roleLabel = match ($role) {
            'pkl' => 'Siswa PKL',
            'magang' => 'Magang Hub',
            'freelancer' => 'Freelancer',
            default => 'Semua Peserta (PKL, Magang Hub & Freelancer)',
        };

        if ($summary->isEmpty()) {
            $pages = collect([collect()]);
        } else {
            $firstPage = $summary->take(14);
            $restPages = $summary->slice(14)->chunk(18);
            $pages = collect([$firstPage])->merge($restPages);
        }

        return view('admin.reports.print', [
            'pages' => $pages,
            'totals' => $totals,
            'month' => $month,
            'year' => $year,
            'role' => $role,
            'search' => $search,
            'periodLabel' => $periodLabel,
            'roleLabel' => $roleLabel,
            'printedAt' => now()->translatedFormat('d F Y, H:i').' WIB',
            'printedBy' => $request->user()?->name ?? 'Admin',
        ]);
    }

    public function show(Request $request, User $user): View
    {
        $month = max(1, min(12, (int) $request->get('month', now()->month)));
        $year = max(2020, min(2035, (int) $request->get('year', now()->year)));

        $user->load('workPolicy');

        $start = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $effectiveEnd = $end->isFuture() ? Carbon::today() : $end;

        $calendarOverrides = Holiday::whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->keyBy(fn (Holiday $h) => $h->date->toDateString());

        $attendances = Attendance::where('user_id', $user->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->keyBy(fn (Attendance $a) => $a->date->toDateString());

        $leaves = LeaveRequest::where('user_id', $user->id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->get();

        $workingDays = $user->workPolicy?->working_days ?? [1, 2, 3, 4, 5];
        $dailyLogs = [];

        foreach (CarbonPeriod::create($start, $end) as $day) {
            $dateStr = $day->toDateString();
            $override = $calendarOverrides->get($dateStr);
            $att = $attendances->get($dateStr);
            $isWeekend = ! in_array($day->dayOfWeekIso, $workingDays, true);
            $isHoliday = $override?->type === 'holiday';
            $isWorkdayOverride = $override?->type === 'workday';
            $isScheduledWorkday = $isWorkdayOverride || (! $isHoliday && ! $isWeekend);
            $isPastOrToday = $day->lte($effectiveEnd);

            $leave = $leaves->first(fn (LeaveRequest $l) => $day->betweenIncluded($l->start_date, $l->end_date));

            $dayState = 'upcoming';
            if ($att) {
                $dayState = match ($att->approval_status) {
                    'approved' => 'approved',
                    'rejected' => 'rejected',
                    default => 'pending',
                };
            } elseif ($isHoliday) {
                $dayState = 'holiday';
            } elseif ($isWeekend && ! $isWorkdayOverride) {
                $dayState = 'weekend';
            } elseif ($leave) {
                $dayState = $leave->type === 'sick' ? 'sick' : 'permit';
            } elseif ($isPastOrToday && $isScheduledWorkday) {
                $dayState = 'alpha';
            }

            $dailyLogs[] = [
                'date' => $day->copy(),
                'dateStr' => $dateStr,
                'override' => $override,
                'attendance' => $att,
                'leave' => $leave,
                'isScheduledWorkday' => $isScheduledWorkday,
                'dayState' => $dayState,
            ];
        }

        $summaryRow = $this->buildMonthlySummary($month, $year, null, '')
            ->firstWhere('user.id', $user->id);

        return view('admin.reports.show', compact(
            'user',
            'month',
            'year',
            'dailyLogs',
            'summaryRow'
        ));
    }

    public function exportPdf(Request $request): Response
    {
        $month = max(1, min(12, (int) $request->get('month', now()->month)));
        $year = max(2020, min(2035, (int) $request->get('year', now()->year)));
        $role = $request->get('role');
        $search = trim((string) $request->get('search', ''));

        $summary = $this->buildMonthlySummary($month, $year, $role, $search);
        $totals = $this->buildTotals($summary);
        $periodLabel = Carbon::createFromDate($year, $month, 1)->translatedFormat('F Y');
        $roleLabel = match ($role) {
            'pkl' => 'Siswa PKL',
            'magang' => 'Magang Hub',
            'freelancer' => 'Freelancer',
            default => 'Semua Peserta (PKL, Magang Hub & Freelancer)',
        };

        $logoPath = public_path('images/company-logo.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;

        $filename = sprintf('Preasence-Rekap-Kehadiran-%04d-%02d.pdf', $year, $month);

        return Pdf::loadView('admin.reports.pdf', [
            'summary' => $summary,
            'totals' => $totals,
            'month' => $month,
            'year' => $year,
            'periodLabel' => $periodLabel,
            'roleLabel' => $roleLabel,
            'logoBase64' => $logoBase64,
            'printedAt' => now()->translatedFormat('d F Y, H:i').' WIB',
            'printedBy' => $request->user()?->name ?? 'Admin',
        ])
            ->setPaper('a4', 'landscape')
            ->stream($filename);
    }

    private function buildMonthlySummary(int $month, int $year, ?string $role, string $search = ''): Collection
    {
        $start = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $effectiveEnd = $end->isFuture() ? Carbon::today() : $end;

        $calendarOverrides = Holiday::whereBetween('date', [$start->toDateString(), $effectiveEnd->toDateString()])->get();
        $holidayDates = $calendarOverrides->where('type', 'holiday')
            ->map(fn ($h) => $h->date->toDateString())
            ->toArray();
        $workdayOverrideDates = $calendarOverrides->where('type', 'workday')
            ->map(fn ($h) => $h->date->toDateString())
            ->toArray();

        $users = User::with('workPolicy')
            ->whereIn('role', ['pkl', 'magang', 'freelancer'])
            ->when($role, fn ($q) => $q->where('role', $role))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('institution_or_division', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderByRaw("CASE role WHEN 'magang' THEN 1 WHEN 'pkl' THEN 2 WHEN 'freelancer' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get();

        $attendances = Attendance::whereBetween('date', [$start->toDateString(), $effectiveEnd->toDateString()])
            ->get()
            ->groupBy('user_id');

        $leaves = LeaveRequest::where('status', 'approved')
            ->whereDate('start_date', '<=', $effectiveEnd->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->get()
            ->groupBy('user_id');

        $overtimes = OvertimeRequest::where('status', 'approved')
            ->whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $effectiveEnd->toDateString())
            ->get()
            ->groupBy('user_id');

        return $users->map(function (User $user) use ($start, $effectiveEnd, $holidayDates, $workdayOverrideDates, $attendances, $leaves, $overtimes) {
            $userAtt = $attendances->get($user->id, collect());
            $userLeaves = $leaves->get($user->id, collect());
            $userOvertimes = $overtimes->get($user->id, collect());

            $validAtt = $userAtt->where('approval_status', '!=', 'rejected');
            $approvedAtt = $userAtt->where('approval_status', 'approved');
            $pendingAtt = $userAtt->where('approval_status', 'pending');
            $rejectedAtt = $userAtt->where('approval_status', 'rejected');

            $validAttDates = $validAtt->map(fn ($a) => $a->date->toDateString())->toArray();
            $workingDays = $user->workPolicy?->working_days ?? [1, 2, 3, 4, 5];

            $effectiveWorkDays = 0;
            $sickDays = 0;
            $permitDays = 0;
            $alphaDays = 0;

            if ($effectiveEnd->gte($start)) {
                foreach (CarbonPeriod::create($start, $effectiveEnd) as $day) {
                    $dateStr = $day->toDateString();
                    $isScheduledWorkday = in_array($day->dayOfWeekIso, $workingDays, true);
                    $isOverrideWorkday = in_array($dateStr, $workdayOverrideDates, true);

                    if (in_array($dateStr, $holidayDates, true) || (! $isScheduledWorkday && ! $isOverrideWorkday)) {
                        continue;
                    }

                    $effectiveWorkDays++;

                    $matchedLeave = $userLeaves->first(function ($leave) use ($day) {
                        return $day->betweenIncluded($leave->start_date, $leave->end_date);
                    });

                    if ($matchedLeave) {
                        $leaveWeight = $matchedLeave->is_half_day ? 0.5 : 1;
                        if ($matchedLeave->type === 'sick') {
                            $sickDays += $leaveWeight;
                        } else {
                            $permitDays += $leaveWeight;
                        }
                    } elseif (! in_array($dateStr, $validAttDates, true)) {
                        $alphaDays++;
                    }
                }
            }

            $approvedPresent = $approvedAtt->count();
            $presentCount = $validAtt->count();
            $workMinutes = (int) $validAtt->sum(fn (Attendance $a) => min((int) $a->work_duration_minutes, 540));
            $missingCheckout = $validAtt->whereNull('check_out_at')->count();
            $attendanceRate = $effectiveWorkDays > 0
                ? round(($presentCount / $effectiveWorkDays) * 100, 1)
                : 0.0;

            return [
                'user' => $user,
                'effective_work_days' => $effectiveWorkDays,
                'present' => $presentCount,
                'approved_present' => $approvedPresent,
                'pending_present' => $pendingAtt->count(),
                'rejected_present' => $rejectedAtt->count(),
                'on_time' => $validAtt->where('check_in_status', 'on_time')->count(),
                'grace' => $validAtt->where('check_in_status', 'grace')->count(),
                'late' => $validAtt->where('check_in_status', 'late')->count(),
                'late_minutes' => (int) $validAtt->sum('late_minutes'),
                'sick_days' => $sickDays,
                'permit_days' => $permitDays,
                'leave' => $sickDays + $permitDays,
                'alpha' => $alphaDays,
                'missing_checkout' => $missingCheckout,
                'work_minutes' => $workMinutes,
                'overtime_minutes' => (int) $userOvertimes->sum('overtime_minutes'),
                'attendance_rate' => $attendanceRate,
            ];
        });
    }

    private function buildTotals(Collection $summary): array
    {
        return [
            'participants' => $summary->count(),
            'effective_work_days' => (int) ($summary->max('effective_work_days') ?? 0),
            'present' => $summary->sum('present'),
            'approved_present' => $summary->sum('approved_present'),
            'pending_present' => $summary->sum('pending_present'),
            'rejected_present' => $summary->sum('rejected_present'),
            'on_time' => $summary->sum('on_time'),
            'grace' => $summary->sum('grace'),
            'late' => $summary->sum('late'),
            'late_minutes' => $summary->sum('late_minutes'),
            'sick_days' => $summary->sum('sick_days'),
            'permit_days' => $summary->sum('permit_days'),
            'leave' => $summary->sum('leave'),
            'alpha' => $summary->sum('alpha'),
            'missing_checkout' => $summary->sum('missing_checkout'),
            'work_minutes' => $summary->sum('work_minutes'),
            'overtime_minutes' => $summary->sum('overtime_minutes'),
        ];
    }
}

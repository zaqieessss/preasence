<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\OfficeLocation;
use App\Models\WorkPolicy;
use App\Services\AttendancePeriodService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load(['workPolicy', 'officeLocation']);
        $today = Carbon::today();

        $policy = $user->workPolicy ?? WorkPolicy::first();
        $office = $user->officeLocation ?? OfficeLocation::where('is_active', true)->first();

        $todayAttendance = Attendance::with('overtimeRequest')
            ->where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        $weekStart = $today->copy()->startOfWeek(Carbon::MONDAY);
        $weekEnd = $today->copy()->endOfWeek(Carbon::SUNDAY);

        $weeklyGraceQuota = $policy?->weekly_grace_quota ?? 2;
        $usedGraceThisWeek = Attendance::where('user_id', $user->id)
            ->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->where('used_grace_tolerance', true)
            ->count();
        $remainingGrace = max(0, $weeklyGraceQuota - $usedGraceThisWeek);

        $defaultPeriod = AttendancePeriodService::defaultPeriod($today);
        $period = AttendancePeriodService::range($defaultPeriod['month'], $defaultPeriod['year']);
        $monthStart = $period['start'];
        $monthEnd = $period['end'];
        $monthAttendances = Attendance::where('user_id', $user->id)
            ->whereBetween('date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get();

        $monthStats = [
            'present' => $monthAttendances->count(),
            'on_time' => $monthAttendances->where('check_in_status', 'on_time')->count(),
            'grace' => $monthAttendances->where('check_in_status', 'grace')->count(),
            'late' => $monthAttendances->where('check_in_status', 'late')->count(),
            'late_minutes' => (int) $monthAttendances->sum('late_minutes'),
            'work_minutes' => (int) $monthAttendances->sum('work_duration_minutes'),
        ];

        $todayHoliday = Holiday::whereDate('date', $today)->first();
        $isHolidayToday = $todayHoliday?->type === 'holiday';
        $isWorkdayOverride = $todayHoliday?->type === 'workday';
        $workingDays = $policy?->working_days ?? [1, 2, 3, 4, 5];
        $isWeekendToday = ! in_array($today->dayOfWeekIso, $workingDays, true);
        $isWorkingDayToday = $isWorkdayOverride || (! $isHolidayToday && ! $isWeekendToday);

        $recentAttendances = Attendance::where('user_id', $user->id)
            ->orderByDesc('date')
            ->limit(5)
            ->get();

        $pendingLeavesCount = LeaveRequest::where('user_id', $user->id)->where('status', 'pending')->count();
        $pendingCorrectionsCount = AttendanceCorrection::where('user_id', $user->id)->where('status', 'pending')->count();

        return view('worker.dashboard', compact(
            'user',
            'policy',
            'office',
            'today',
            'todayAttendance',
            'weeklyGraceQuota',
            'usedGraceThisWeek',
            'remainingGrace',
            'monthStats',
            'isHolidayToday',
            'todayHoliday',
            'isWeekendToday',
            'isWorkdayOverride',
            'isWorkingDayToday',
            'recentAttendances',
            'pendingLeavesCount',
            'pendingCorrectionsCount'
        ));
    }
}

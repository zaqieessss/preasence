<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\OfficeLocation;
use App\Models\OvertimeRequest;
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

        $approvedLeaveToday = LeaveRequest::where('user_id', $user->id)
            ->where('status', 'approved')
            ->where('is_half_day', false)
            ->whereDate('start_date', '<=', $today->toDateString())
            ->whereDate('end_date', '>=', $today->toDateString())
            ->first();
        $isOnLeaveToday = (bool) $approvedLeaveToday;

        $todayHoliday = Holiday::whereDate('date', $today)->first();
        $isHolidayToday = $todayHoliday?->type === 'holiday';
        $isWorkdayOverride = $todayHoliday?->isWorkdayForUser($user) ?? false;
        $workingDays = $policy?->working_days ?? [1, 2, 3, 4, 5];
        $isWeekendToday = ! in_array($today->dayOfWeekIso, $workingDays, true);
        $isWorkingDayToday = ! $isOnLeaveToday && ($isWorkdayOverride || (! $isHolidayToday && ! $isWeekendToday));

        $recentAttendances = Attendance::where('user_id', $user->id)
            ->orderByDesc('date')
            ->limit(5)
            ->get();

        $pendingLeavesCount = LeaveRequest::where('user_id', $user->id)->where('status', 'pending')->count();
        $pendingCorrectionsCount = AttendanceCorrection::where('user_id', $user->id)->where('status', 'pending')->count();

        $canOvertime = in_array($user->role, ['magang', 'freelancer'], true);
        $todayOvertime = $canOvertime
            ? OvertimeRequest::where('user_id', $user->id)
                ->whereDate('date', $today)
                ->where('status', '!=', 'rejected')
                ->latest()
                ->first()
            : null;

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
            'isOnLeaveToday',
            'approvedLeaveToday',
            'recentAttendances',
            'pendingLeavesCount',
            'pendingCorrectionsCount',
            'canOvertime',
            'todayOvertime'
        ));
    }

    public function liveSync(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $uid = $request->user()->id;
        $fingerprint = implode('|', [
            Attendance::where('user_id', $uid)->max('updated_at'),
            Attendance::where('user_id', $uid)->count(),
            LeaveRequest::where('user_id', $uid)->max('updated_at'),
            LeaveRequest::where('user_id', $uid)->count(),
            AttendanceCorrection::where('user_id', $uid)->max('updated_at'),
            AttendanceCorrection::where('user_id', $uid)->count(),
            OvertimeRequest::where('user_id', $uid)->max('updated_at'),
            OvertimeRequest::where('user_id', $uid)->count(),
        ]);

        return response()->json(['version' => sha1($fingerprint)]);
    }
}

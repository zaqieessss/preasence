<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\OfficeLocation;
use App\Models\User;
use App\Models\WorkPolicy;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $today = Carbon::today();
        $range = $request->get('range', '7days');

        $participantRoles = ['pkl', 'magang', 'freelancer'];

        $activeParticipants = User::with('workPolicy')
            ->whereIn('role', $participantRoles)
            ->where('is_active', true)
            ->get();

        $totalParticipants = $activeParticipants->count();

        $todayAttendances = Attendance::with(['user', 'officeLocation'])
            ->whereDate('date', $today)
            ->orderByDesc('check_in_at')
            ->get();

        $approvedLeavesToday = LeaveRequest::with('user')
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->get();

        $onLeaveUserIds = $approvedLeavesToday->pluck('user_id')->unique();
        $checkedInUserIds = $todayAttendances->pluck('user_id')->unique();

        $presentCount = $todayAttendances->count();
        $onTimeCount = $todayAttendances->whereIn('check_in_status', ['on_time', 'grace'])->count();
        $pureOnTimeToday = $todayAttendances->where('check_in_status', 'on_time')->count();
        $graceUsedToday = $todayAttendances->where('check_in_status', 'grace')->count();
        $lateAttendances = $todayAttendances->where('check_in_status', 'late');
        $lateCount = $lateAttendances->count();
        $avgLateMinutes = $lateCount > 0 ? (int) round($lateAttendances->avg('late_minutes')) : 0;
        $leaveCount = $onLeaveUserIds->count();

        $todayCalendar = Holiday::whereDate('date', $today)->first();
        $isHolidayToday = $todayCalendar?->type === 'holiday';
        $isWorkdayOverride = $todayCalendar?->type === 'workday';
        $isWorkingDayToday = $isWorkdayOverride || (! $isHolidayToday && in_array($today->dayOfWeekIso, [1, 2, 3, 4, 5], true));

        $missingUsers = $isWorkingDayToday
            ? $activeParticipants->filter(function (User $user) use ($checkedInUserIds, $onLeaveUserIds, $today, $todayCalendar) {
                $workingDays = $user->workPolicy?->working_days ?? [1, 2, 3, 4, 5];
                $userWorkdayOverride = $todayCalendar?->isWorkdayForUser($user) ?? false;

                return ($userWorkdayOverride || in_array($today->dayOfWeekIso, $workingDays, true))
                    && ! $checkedInUserIds->contains($user->id)
                    && ! $onLeaveUserIds->contains($user->id);
            })->values()
            : collect();

        $missingCount = $missingUsers->count();

        // Stacked Bar Trend Data (Tepat Waktu, Toleransi, Terlambat)
        $daysCount = $range === '14days' ? 14 : 7;
        $chartLabels = [];
        $chartOnTime = [];
        $chartGrace = [];
        $chartLate = [];

        for ($i = $daysCount - 1; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $chartLabels[] = $date->translatedFormat('d M');

            $dayAtt = Attendance::whereDate('date', $date)->get();
            $chartOnTime[] = $dayAtt->where('check_in_status', 'on_time')->count();
            $chartGrace[] = $dayAtt->where('check_in_status', 'grace')->count();
            $chartLate[] = $dayAtt->where('check_in_status', 'late')->count();
        }

        $roleCounts = [
            'pkl' => $activeParticipants->where('role', 'pkl')->count(),
            'magang' => $activeParticipants->where('role', 'magang')->count(),
            'freelancer' => $activeParticipants->where('role', 'freelancer')->count(),
        ];

        $attendancePct = $totalParticipants > 0 ? (int) round(($presentCount / $totalParticipants) * 100) : 0;
        $onTimePct = $presentCount > 0 ? (int) round(($onTimeCount / $presentCount) * 100) : 0;

        $primaryOffice = OfficeLocation::where('is_active', true)->first();
        $defaultPolicy = WorkPolicy::first();

        $pendingCheckinsList = Attendance::with('user')
            ->where('approval_status', 'pending')
            ->orderByDesc('date')
            ->orderByDesc('check_in_at')
            ->limit(4)
            ->get();

        $pendingCheckinsCount = Attendance::where('approval_status', 'pending')->count();
        $pendingCheckoutsCount = Attendance::whereNotNull('check_out_at')->where('checkout_approval_status', 'pending')->count();
        $pendingLeavesCount = LeaveRequest::where('status', 'pending')->count();
        $pendingCorrectionsCount = AttendanceCorrection::where('status', 'pending')->count();

        return view('admin.dashboard', [
            'today' => $today,
            'range' => $range,
            'isWorkingDayToday' => $isWorkingDayToday,
            'isHolidayToday' => $isHolidayToday,
            'totalParticipants' => $totalParticipants,
            'presentCount' => $presentCount,
            'attendancePct' => $attendancePct,
            'onTimeCount' => $onTimeCount,
            'onTimePct' => $onTimePct,
            'pureOnTimeToday' => $pureOnTimeToday,
            'graceUsedToday' => $graceUsedToday,
            'lateCount' => $lateCount,
            'avgLateMinutes' => $avgLateMinutes,
            'leaveCount' => $leaveCount,
            'missingCount' => $missingCount,
            'missingUsers' => $missingUsers->take(8),
            'chartLabels' => $chartLabels,
            'chartOnTime' => $chartOnTime,
            'chartGrace' => $chartGrace,
            'chartLate' => $chartLate,
            'roleCounts' => $roleCounts,
            'primaryOffice' => $primaryOffice,
            'defaultPolicy' => $defaultPolicy,
            'pendingCheckinsList' => $pendingCheckinsList,
            'pendingCheckinsCount' => $pendingCheckinsCount,
            'pendingCheckoutsCount' => $pendingCheckoutsCount,
            'pendingLeavesCount' => $pendingLeavesCount,
            'pendingCorrectionsCount' => $pendingCorrectionsCount,
            'todayAttendances' => $todayAttendances->take(6),
        ]);
    }

    public function liveSync(): \Illuminate\Http\JsonResponse
    {
        $fingerprint = implode('|', [
            Attendance::max('updated_at'),
            Attendance::count(),
            LeaveRequest::max('updated_at'),
            LeaveRequest::count(),
            AttendanceCorrection::max('updated_at'),
            AttendanceCorrection::count(),
            \App\Models\OvertimeRequest::max('updated_at'),
            \App\Models\OvertimeRequest::count(),
        ]);

        return response()->json(['version' => sha1($fingerprint)]);
    }
}

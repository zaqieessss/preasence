<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\OfficeLocation;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Models\WorkPolicy;
use App\Services\AttendancePeriodService;
use App\Services\ImageCompressionService;
use App\Services\OvertimeWorkflowService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AttendanceController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user()->load(['workPolicy', 'officeLocation']);
        $today = Carbon::today();

        $policy = $user->workPolicy ?? WorkPolicy::first();
        $office = $user->officeLocation ?? OfficeLocation::where('is_active', true)->first();

        $todayAttendance = Attendance::with(['overtimeRequest', 'officeLocation'])
            ->where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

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
            'late' => $monthAttendances->where('check_in_status', 'late')->count(),
            'late_minutes' => (int) $monthAttendances->sum('late_minutes'),
            'work_minutes' => (int) $monthAttendances->sum(fn (Attendance $a) => min((int) $a->work_duration_minutes, 540)),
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

        $recentAttendances = Attendance::with(['officeLocation', 'overtimeRequest'])
            ->where('user_id', $user->id)
            ->orderByDesc('date')
            ->limit(5)
            ->get()
            ->map(fn (Attendance $att) => $this->formatAttendance($att));

        return response()->json([
            'today' => $today->toDateString(),
            'today_label' => $today->translatedFormat('l, d F Y'),
            'can_overtime' => in_array($user->role, ['magang', 'freelancer'], true),
            'policy' => $policy ? [
                'name' => $policy->name,
                'start_time' => substr((string) $policy->start_time, 0, 5),
                'end_time' => substr((string) $policy->end_time, 0, 5),
                'require_gps_radius' => (bool) $policy->require_gps_radius,
                'require_logbook' => (bool) $policy->require_logbook,
            ] : null,
            'office' => $office ? [
                'id' => $office->id,
                'name' => $office->name,
                'address' => $office->address,
                'latitude' => (float) $office->latitude,
                'longitude' => (float) $office->longitude,
                'radius_meters' => (int) $office->radius_meters,
            ] : null,
            'is_holiday_today' => $isHolidayToday,
            'today_holiday_name' => $todayHoliday?->name,
            'is_weekend_today' => $isWeekendToday,
            'is_workday_override' => $isWorkdayOverride,
            'is_on_leave_today' => $isOnLeaveToday,
            'today_leave_type' => $approvedLeaveToday?->type,
            'is_working_day_today' => $isWorkingDayToday,
            'today_attendance' => $todayAttendance ? $this->formatAttendance($todayAttendance) : null,
            'today_overtime' => ($canOvertime = in_array($user->role, ['magang', 'freelancer'], true))
                ? (function () use ($user, $today) {
                    $ot = OvertimeRequest::where('user_id', $user->id)
                        ->whereDate('date', $today)
                        ->where('status', '!=', 'rejected')
                        ->latest()
                        ->first();
                    return $ot ? $this->formatOvertime($ot) : null;
                })()
                : null,
            'month_stats' => $monthStats,
            'recent_attendances' => $recentAttendances,
            'pending_leaves_count' => LeaveRequest::where('user_id', $user->id)->where('status', 'pending')->count(),
            'pending_corrections_count' => AttendanceCorrection::where('user_id', $user->id)->where('status', 'pending')->count(),
        ]);
    }

    public function liveSync(Request $request): JsonResponse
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

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $defaultPeriod = AttendancePeriodService::defaultPeriod();
        $month = max(1, min(12, (int) $request->get('month', $defaultPeriod['month'])));
        $year = max(2020, min(2035, (int) $request->get('year', $defaultPeriod['year'])));

        $period = AttendancePeriodService::range($month, $year);
        $start = $period['start'];
        $end = $period['end'];

        $attendances = Attendance::with(['officeLocation', 'overtimeRequest'])
            ->where('user_id', $user->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('date')
            ->get();

        return response()->json([
            'month' => $month,
            'year' => $year,
            'summary' => [
                'present' => $attendances->count(),
                'on_time' => $attendances->where('check_in_status', 'on_time')->count(),
                'late' => $attendances->where('check_in_status', 'late')->count(),
                'late_minutes' => (int) $attendances->sum('late_minutes'),
                'work_minutes' => (int) $attendances->sum(fn (Attendance $a) => min((int) $a->work_duration_minutes, 540)),
            ],
            'attendances' => $attendances->map(fn (Attendance $att) => $this->formatAttendance($att))->values(),
        ]);
    }

    public function checkIn(Request $request): JsonResponse
    {
        $user = $request->user()->load(['workPolicy', 'officeLocation']);
        $policy = $user->workPolicy ?? WorkPolicy::first();
        $office = $user->officeLocation ?? OfficeLocation::where('is_active', true)->first();

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'photo_data' => ['nullable', 'string'],
        ]);

        $today = Carbon::today();
        $workingDays = $policy?->working_days ?? [1, 2, 3, 4, 5];
        $calendarEntry = Holiday::whereDate('date', $today)->first();

        if ($calendarEntry?->type === 'holiday') {
            return response()->json([
                'message' => "Hari ini adalah hari libur ({$calendarEntry->name}). Tidak wajib melakukan check-in.",
            ], 422);
        }

        if (! ($calendarEntry?->isWorkdayForUser($user) ?? false) && ! in_array($today->dayOfWeekIso, $workingDays, true)) {
            return response()->json([
                'message' => 'Hari ini adalah akhir pekan ('.$today->translatedFormat('l').'). Tidak wajib melakukan check-in.',
            ], 422);
        }

        $approvedLeaveToday = LeaveRequest::where('user_id', $user->id)
            ->where('status', 'approved')
            ->where('is_half_day', false)
            ->whereDate('start_date', '<=', $today->toDateString())
            ->whereDate('end_date', '>=', $today->toDateString())
            ->exists();

        if ($approvedLeaveToday) {
            return response()->json([
                'message' => 'Anda sedang dalam masa izin/sakit yang disetujui hari ini. Tidak wajib melakukan check-in.',
            ], 422);
        }

        $existing = Attendance::where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        if ($existing && $existing->approval_status !== 'rejected') {
            return response()->json([
                'message' => 'Anda sudah melakukan Check-in hari ini.',
            ], 422);
        }

        if (($policy?->require_gps_radius ?? true) && $office) {
            $distance = $this->calculateDistanceMeters(
                $office->latitude,
                $office->longitude,
                (float) $validated['latitude'],
                (float) $validated['longitude'],
            );

            if ($distance > $office->radius_meters) {
                return response()->json([
                    'message' => "Anda berada {$distance}m dari {$office->name} (batas radius {$office->radius_meters}m).",
                ], 422);
            }
        }

        $photoPath = $this->resolvePhotoPath($request, 'in');
        if (! $photoPath) {
            return response()->json([
                'message' => 'Foto selfie kamera wajib diambil langsung sebelum Check-in.',
            ], 422);
        }

        $now = now();
        $startTime = LeaveRequest::effectiveCheckInStartTime($user->id, $today, $policy?->start_time ?? '08:00:00');
        $onTimeCutoff = $startTime->copy()->addSeconds(59);

        if ($now->lte($onTimeCutoff)) {
            $status = 'on_time';
            $lateMinutes = 0;
        } else {
            $status = 'late';
            $lateMinutes = max(1, (int) $startTime->diffInMinutes($now));
        }

        $payload = [
            'office_location_id' => $office?->id,
            'work_mode' => 'wfo',
            'check_in_at' => $now,
            'check_in_lat' => $validated['latitude'],
            'check_in_lng' => $validated['longitude'],
            'check_in_photo' => $photoPath,
            'check_in_status' => $status,
            'late_minutes' => $lateMinutes,
            'used_grace_tolerance' => false,
            'approval_status' => 'pending',
            'approved_by' => null,
            'approved_at' => null,
            'approval_note' => null,
            'check_out_at' => null,
            'check_out_lat' => null,
            'check_out_lng' => null,
            'check_out_photo' => null,
            'checkout_approval_status' => null,
            'checkout_approved_by' => null,
            'checkout_approved_at' => null,
            'checkout_approval_note' => null,
            'work_duration_minutes' => null,
            'logbook_note' => null,
        ];

        $txResult = DB::transaction(function () use ($user, $today, $payload): array {
            User::whereKey($user->id)->lockForUpdate()->first();

            $lockedExisting = Attendance::where('user_id', $user->id)
                ->whereDate('date', $today)
                ->lockForUpdate()
                ->first();

            if ($lockedExisting && $lockedExisting->approval_status !== 'rejected') {
                return ['duplicate' => true, 'resubmit' => false, 'attendance' => null];
            }

            if ($lockedExisting) {
                foreach ([$lockedExisting->check_in_photo, $lockedExisting->check_out_photo] as $oldPhoto) {
                    if ($oldPhoto) {
                        Storage::disk('public')->delete($oldPhoto);
                    }
                }
                OvertimeRequest::where('attendance_id', $lockedExisting->id)
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'rejected',
                        'review_note' => 'Dibatalkan otomatis karena check-in ulang.',
                    ]);
                $lockedExisting->update($payload);

                return [
                    'duplicate' => false,
                    'resubmit' => true,
                    'attendance' => $lockedExisting->fresh(['officeLocation', 'overtimeRequest']),
                ];
            }

            $created = Attendance::create(array_merge([
                'user_id' => $user->id,
                'date' => $today->toDateString(),
            ], $payload))->load(['officeLocation', 'overtimeRequest']);

            return ['duplicate' => false, 'resubmit' => false, 'attendance' => $created];
        });

        if ($txResult['duplicate']) {
            Storage::disk('public')->delete($photoPath);

            return response()->json(['message' => 'Anda sudah melakukan Check-in hari ini.'], 422);
        }

        $isResubmit = $txResult['resubmit'];
        $attendance = $txResult['attendance'];

        $statusLabel = $status === 'on_time' ? 'Tepat Waktu' : "Terlambat {$lateMinutes} menit";
        $messagePrefix = $isResubmit ? 'Check-in ulang berhasil dikirim' : 'Check-in berhasil';

        return response()->json([
            'message' => "{$messagePrefix} pukul {$now->format('H:i')} WIB ({$statusLabel}).",
            'attendance' => $this->formatAttendance($attendance),
        ]);
    }

    public function checkOut(Request $request): JsonResponse
    {
        $user = $request->user()->load(['workPolicy', 'officeLocation']);
        $policy = $user->workPolicy ?? WorkPolicy::first();
        $office = $user->officeLocation ?? OfficeLocation::where('is_active', true)->first();

        $isOvertime = $request->boolean('is_overtime');
        if ($isOvertime && ! in_array($user->role, ['magang', 'freelancer'], true)) {
            return response()->json([
                'message' => 'Pengajuan lembur hanya tersedia untuk Magang Hub dan Freelancer.',
            ], 422);
        }

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'logbook_note' => [($policy?->require_logbook ?? true) ? 'required' : 'nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'photo_data' => ['nullable', 'string'],
            'overtime_end_time' => [$isOvertime ? 'required' : 'nullable', 'date_format:H:i'],
            'overtime_supervisor_name' => ['nullable', 'string', 'max:120'],
            'overtime_reason' => [$isOvertime ? 'required' : 'nullable', 'string', 'max:1000'],
        ]);

        $today = Carbon::today();
        $attendance = Attendance::where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        if (! $attendance) {
            return response()->json(['message' => 'Anda belum melakukan Check-in hari ini.'], 422);
        }

        if ($attendance->approval_status === 'rejected') {
            return response()->json(['message' => 'Check-in Anda ditolak admin. Silakan kirim check-in ulang terlebih dahulu.'], 422);
        }

        if ($attendance->check_out_at) {
            return response()->json(['message' => 'Anda sudah melakukan Check-out hari ini.'], 422);
        }

        if (($policy?->require_gps_radius ?? true) && $office) {
            $distance = $this->calculateDistanceMeters(
                $office->latitude,
                $office->longitude,
                (float) $validated['latitude'],
                (float) $validated['longitude'],
            );

            if ($distance > $office->radius_meters) {
                return response()->json([
                    'message' => "Anda berada {$distance}m dari {$office->name} (batas radius {$office->radius_meters}m).",
                ], 422);
            }
        }

        $photoPath = $this->resolvePhotoPath($request, 'out');
        if (! $photoPath) {
            return response()->json([
                'message' => 'Foto selfie kamera wajib diambil langsung sebelum Check-out.',
            ], 422);
        }

        $now = now();
        $overtimeStart = $today->copy()->setTimeFromTimeString($policy?->end_time ?? '17:00:00');
        $overtimeMinutes = 0;
        $effectiveOvertimeEnd = null;

        if ($isOvertime) {
            if ($now->lte($overtimeStart)) {
                return response()->json([
                    'message' => 'Pengajuan lembur hanya dapat dilakukan setelah jam pulang kantor ('.$overtimeStart->format('H:i').' WIB).',
                ], 422);
            }

            $requestedEnd = Carbon::createFromFormat('Y-m-d H:i', $today->toDateString().' '.$validated['overtime_end_time']);
            if ($requestedEnd->lte($overtimeStart)) {
                return response()->json([
                    'message' => 'Jam akhir lembur harus lebih dari jam pulang kantor ('.$overtimeStart->format('H:i').' WIB).',
                ], 422);
            }

            if ($requestedEnd->gt($now->copy()->addMinutes(2))) {
                return response()->json([
                    'message' => 'Jam akhir lembur tidak boleh melebihi waktu check-out saat ini ('.$now->format('H:i').' WIB).',
                ], 422);
            }

            $maxOvertimeEnd = $today->copy()->setTime(22, 0, 0);
            if ($requestedEnd->gt($maxOvertimeEnd)) {
                return response()->json([
                    'message' => 'Batas maksimal lembur adalah pukul 22:00 WIB.',
                ], 422);
            }

            $effectiveOvertimeEnd = $requestedEnd;
            $overtimeMinutes = (int) $overtimeStart->diffInMinutes($effectiveOvertimeEnd);
        }

        $regularStart = $today->copy()->setTimeFromTimeString($policy?->start_time ?? '08:00:00');
        $effectiveRegularStart = ($attendance->check_in_at && $attendance->check_in_at->gt($regularStart))
            ? $attendance->check_in_at
            : $regularStart;
        $regularEnd = $now->gt($overtimeStart) ? $overtimeStart : $now;
        $durationMinutes = ($attendance->check_in_at && $regularEnd->gt($effectiveRegularStart))
            ? min(540, (int) $effectiveRegularStart->diffInMinutes($regularEnd))
            : 0;

        $checkedOut = DB::transaction(function () use ($attendance, $user, $today, $now, $validated, $photoPath, $durationMinutes, $isOvertime, $effectiveOvertimeEnd, $overtimeStart, $overtimeMinutes): bool {
            $lockedAtt = Attendance::whereKey($attendance->id)->lockForUpdate()->firstOrFail();
            if ($lockedAtt->check_out_at) {
                return false;
            }

            $lockedAtt->update([
                'check_out_at' => $now,
                'check_out_lat' => $validated['latitude'],
                'check_out_lng' => $validated['longitude'],
                'check_out_photo' => $photoPath,
                'checkout_approval_status' => 'pending',
                'checkout_approved_by' => null,
                'checkout_approved_at' => null,
                'checkout_approval_note' => null,
                'work_duration_minutes' => $durationMinutes,
                'logbook_note' => $validated['logbook_note'] ?? null,
            ]);

            if ($isOvertime && $effectiveOvertimeEnd) {
                OvertimeRequest::create([
                    'user_id' => $user->id,
                    'attendance_id' => $lockedAtt->id,
                    'date' => $today->toDateString(),
                    'start_time' => $overtimeStart->format('H:i:s'),
                    'end_time' => $effectiveOvertimeEnd->format('H:i:s'),
                    'overtime_minutes' => $overtimeMinutes,
                    'reason' => $validated['overtime_reason'],
                    'supervisor_name' => trim((string) ($validated['overtime_supervisor_name'] ?? '')) ?: null,
                    'check_out_at' => $now,
                    'check_out_lat' => $validated['latitude'],
                    'check_out_lng' => $validated['longitude'],
                    'check_out_photo' => $photoPath,
                    'status' => 'pending',
                ]);
            }

            return true;
        });

        if (! $checkedOut) {
            Storage::disk('public')->delete($photoPath);

            return response()->json(['message' => 'Anda sudah melakukan Check-out hari ini.'], 422);
        }

        if ($isOvertime && $effectiveOvertimeEnd) {
            $otHours = intdiv($overtimeMinutes, 60);
            $otMins = $overtimeMinutes % 60;
            $message = "Check-out & pengajuan lembur ({$otHours} jam {$otMins} menit) berhasil dikirim pukul {$now->format('H:i')} WIB.";
        } else {
            $message = "Check-out berhasil pukul {$now->format('H:i')} WIB.";
        }

        return response()->json([
            'message' => $message,
            'attendance' => $this->formatAttendance($attendance->fresh(['officeLocation', 'overtimeRequest'])),
        ]);
    }

    public function startOvertime(Request $request, OvertimeWorkflowService $overtimeService): JsonResponse
    {
        $user = $request->user();
        $today = Carbon::today();
        $todayAttendance = Attendance::where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        if ($err = $overtimeService->canStartOvertimeOnDate($user, $today, $todayAttendance)) {
            return response()->json(['message' => $err], 422);
        }

        $planned = null;
        if ($request->filled('overtime_request_id')) {
            $planned = OvertimeRequest::where('id', (int) $request->input('overtime_request_id'))
                ->where('user_id', $user->id)
                ->whereDate('date', $today->toDateString())
                ->where('status', '!=', 'rejected')
                ->whereNull('check_in_at')
                ->first();

            if (! $planned) {
                return response()->json(['message' => 'Pengajuan lembur terencana tidak ditemukan.'], 404);
            }
        }

        $rules = [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'photo_data' => ['nullable', 'string'],
        ];

        if (! $planned) {
            $rules['supervisor_name'] = ['required', 'string', 'max:120'];
            $rules['reason'] = ['required', 'string', 'max:1000'];
            $rules['end_time'] = ['required', 'date_format:H:i'];
            $rules['proof_attachment'] = ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'];
        }

        $validated = $request->validate($rules);

        if ($gpsErr = $overtimeService->validateGpsRadius($user, (float) $validated['latitude'], (float) $validated['longitude'])) {
            return response()->json(['message' => $gpsErr], 422);
        }

        $photoPath = $overtimeService->storePhoto($request, 'photo', 'photo_data', 'overtime-photos', 'ot-in');
        if (! $photoPath) {
            return response()->json(['message' => 'Foto selfie mulai lembur wajib dilampirkan.'], 422);
        }

        $now = now();
        if ($planned) {
            $planned->update([
                'attendance_id' => $todayAttendance?->id,
                'start_time' => $now->format('H:i:s'),
                'check_in_at' => $now,
                'check_in_lat' => $validated['latitude'],
                'check_in_lng' => $validated['longitude'],
                'check_in_photo' => $photoPath,
                'proof_deadline_at' => $planned->proof_deadline_at ?? $now->copy()->addDays(3)->endOfDay(),
            ]);
            $overtime = $planned->fresh();
        } else {
            $proofPath = $overtimeService->storeProofAttachment($request, 'proof_attachment');
            $overtime = OvertimeRequest::create([
                'user_id' => $user->id,
                'attendance_id' => $todayAttendance?->id,
                'date' => $today->toDateString(),
                'start_time' => $now->format('H:i:s'),
                'end_time' => $validated['end_time'].':00',
                'overtime_minutes' => 0,
                'reason' => $validated['reason'],
                'supervisor_name' => $validated['supervisor_name'],
                'check_in_at' => $now,
                'check_in_lat' => $validated['latitude'],
                'check_in_lng' => $validated['longitude'],
                'check_in_photo' => $photoPath,
                'proof_attachment' => $proofPath,
                'proof_deadline_at' => $now->copy()->addDays(3)->endOfDay(),
                'status' => 'pending',
            ]);
        }

        return response()->json([
            'message' => "Lembur dimulai pukul {$now->format('H:i')} WIB.",
            'overtime' => $this->formatOvertime($overtime),
        ]);
    }

    public function finishOvertime(Request $request, OvertimeRequest $overtimeRequest, OvertimeWorkflowService $overtimeService): JsonResponse
    {
        $user = $request->user();
        abort_if($overtimeRequest->user_id !== $user->id, 403);

        if ($overtimeRequest->status === 'rejected') {
            return response()->json(['message' => 'Pengajuan lembur yang sudah ditolak tidak dapat diselesaikan.'], 422);
        }

        if (! $overtimeRequest->check_in_at) {
            return response()->json(['message' => 'Lembur belum dimulai.'], 422);
        }

        if ($overtimeRequest->check_out_at) {
            return response()->json(['message' => 'Lembur ini sudah diselesaikan.'], 422);
        }

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'photo_data' => ['nullable', 'string'],
        ]);

        if ($gpsErr = $overtimeService->validateGpsRadius($user, (float) $validated['latitude'], (float) $validated['longitude'])) {
            return response()->json(['message' => $gpsErr], 422);
        }

        $photoPath = $overtimeService->storePhoto($request, 'photo', 'photo_data', 'overtime-photos', 'ot-out');
        if (! $photoPath) {
            return response()->json(['message' => 'Foto selfie selesai lembur wajib dilampirkan.'], 422);
        }

        $now = now();
        $finished = DB::transaction(function () use ($overtimeRequest, $validated, $photoPath, $now): bool {
            $locked = OvertimeRequest::whereKey($overtimeRequest->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'rejected' || ! $locked->check_in_at || $locked->check_out_at) {
                return false;
            }

            $actualMinutes = max(1, (int) $locked->check_in_at->diffInMinutes($now));
            $locked->update([
                'check_out_at' => $now,
                'check_out_lat' => $validated['latitude'],
                'check_out_lng' => $validated['longitude'],
                'check_out_photo' => $photoPath,
                'overtime_minutes' => $actualMinutes,
            ]);

            return true;
        });

        if (! $finished) {
            Storage::disk('public')->delete($photoPath);

            return response()->json(['message' => 'Lembur ini sudah diselesaikan atau ditolak.'], 422);
        }

        return response()->json([
            'message' => "Selesai lembur pukul {$now->format('H:i')} WIB.",
            'overtime' => $this->formatOvertime($overtimeRequest->fresh()),
        ]);
    }

    private function formatOvertime(OvertimeRequest $ot): array
    {
        return [
            'id' => $ot->id,
            'date' => $ot->date?->toDateString(),
            'start_time' => $ot->check_in_at?->format('H:i') ?? ($ot->start_time ? substr((string) $ot->start_time, 0, 5) : null),
            'estimated_end_time' => $ot->end_time ? substr((string) $ot->end_time, 0, 5) : null,
            'end_time' => $ot->check_out_at?->format('H:i'),
            'overtime_minutes' => (int) $ot->overtime_minutes,
            'supervisor_name' => $ot->supervisor_name,
            'reason' => $ot->reason,
            'has_proof' => (bool) $ot->proof_attachment,
            'proof_expired' => $ot->isProofExpired(),
            'proof_days_remaining' => $ot->proofDaysRemaining(),
            'status' => $ot->status,
        ];
    }

    private function resolvePhotoPath(Request $request, string $prefix): ?string
    {
        $compressor = app(ImageCompressionService::class);

        if ($request->hasFile('photo')) {
            return $compressor->storeUploadedImage($request->file('photo'), 'attendance-photos', $prefix);
        }

        return $compressor->storeBase64Image($request->input('photo_data'), 'attendance-photos', $prefix);
    }

    private function calculateDistanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * (sin($dLng / 2) ** 2);

        return (int) round($earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a)));
    }

    private function formatAttendance(Attendance $att): array
    {
        return [
            'id' => $att->id,
            'date' => $att->date?->toDateString(),
            'date_label' => $att->date?->translatedFormat('D, d M Y'),
            'check_in_at' => $att->check_in_at?->format('H:i'),
            'check_out_at' => $att->check_out_at?->format('H:i'),
            'check_in_status' => $att->check_in_status,
            'late_minutes' => (int) $att->late_minutes,
            'work_duration_minutes' => $att->work_duration_minutes !== null ? min((int) $att->work_duration_minutes, 540) : null,
            'approval_status' => $att->approval_status,
            'approval_note' => $att->approval_note,
            'logbook_note' => $att->logbook_note,
            'office_name' => $att->officeLocation?->name,
            'overtime' => $att->overtimeRequest ? [
                'id' => $att->overtimeRequest->id,
                'start_time' => substr((string) $att->overtimeRequest->start_time, 0, 5),
                'end_time' => substr((string) $att->overtimeRequest->end_time, 0, 5),
                'overtime_minutes' => (int) $att->overtimeRequest->overtime_minutes,
                'status' => $att->overtimeRequest->status,
                'reason' => $att->overtimeRequest->reason,
                'supervisor_name' => $att->overtimeRequest->supervisor_name,
            ] : null,
        ];
    }
}

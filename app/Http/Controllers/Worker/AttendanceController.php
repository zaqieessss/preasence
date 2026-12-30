<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $defaultPeriod = AttendancePeriodService::defaultPeriod();
        $month = max(1, min(12, (int) $request->get('month', $defaultPeriod['month'])));
        $year = max(2020, min(2035, (int) $request->get('year', $defaultPeriod['year'])));

        $period = AttendancePeriodService::range($month, $year);
        $start = $period['start'];
        $end = $period['end'];

        $attendances = Attendance::with('officeLocation')
            ->where('user_id', $user->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('date')
            ->limit(15)
            ->get();

        $allMonth = Attendance::where('user_id', $user->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->get();

        $summary = [
            'present' => $allMonth->count(),
            'on_time' => $allMonth->where('check_in_status', 'on_time')->count(),
            'grace' => $allMonth->where('check_in_status', 'grace')->count(),
            'late' => $allMonth->where('check_in_status', 'late')->count(),
            'late_minutes' => (int) $allMonth->sum('late_minutes'),
            'work_minutes' => (int) $allMonth->sum('work_duration_minutes'),
        ];

        return view('worker.attendances.index', compact('attendances', 'summary', 'month', 'year'));
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $user = $request->user()->load(['workPolicy', 'officeLocation']);
        $policy = $user->workPolicy ?? WorkPolicy::first();
        $office = $user->officeLocation ?? OfficeLocation::where('is_active', true)->first();

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'photo_data' => ['required', 'string'],
        ]);

        $today = Carbon::today();
        $workingDays = $policy?->working_days ?? [1, 2, 3, 4, 5];
        $calendarEntry = Holiday::whereDate('date', $today)->first();

        if ($calendarEntry?->type === 'holiday') {
            return back()->withErrors([
                'attendance' => "Hari ini adalah hari libur ({$calendarEntry->name}). Tidak wajib melakukan check-in.",
            ]);
        }

        if (! ($calendarEntry?->isWorkdayForUser($user) ?? false) && ! in_array($today->dayOfWeekIso, $workingDays, true)) {
            return back()->withErrors([
                'attendance' => 'Hari ini adalah akhir pekan ('.$today->translatedFormat('l').'). Tidak wajib melakukan check-in.',
            ]);
        }

        $approvedLeaveToday = LeaveRequest::where('user_id', $user->id)
            ->where('status', 'approved')
            ->where('is_half_day', false)
            ->whereDate('start_date', '<=', $today->toDateString())
            ->whereDate('end_date', '>=', $today->toDateString())
            ->exists();

        if ($approvedLeaveToday) {
            return back()->withErrors([
                'attendance' => 'Anda sedang dalam masa izin/sakit yang disetujui hari ini. Tidak wajib melakukan check-in.',
            ]);
        }

        if (($policy?->require_gps_radius ?? true) && $office) {
            $distance = $this->calculateDistanceMeters(
                $office->latitude,
                $office->longitude,
                (float) $validated['latitude'],
                (float) $validated['longitude'],
            );

            if ($distance > $office->radius_meters) {
                return back()->withErrors([
                    'location' => "Anda berada {$distance}m dari {$office->name} (batas radius {$office->radius_meters}m).",
                ]);
            }
        }

        $photoPath = $this->storeAttendancePhoto($validated['photo_data'], 'in');
        if (! $photoPath) {
            return back()->withErrors(['photo' => 'Foto selfie kamera wajib diambil langsung sebelum Check-in.']);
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

        $usedGrace = false;

        $payload = [
            'office_location_id' => $office?->id,
            'work_mode' => 'wfo',
            'check_in_at' => $now,
            'check_in_lat' => $validated['latitude'],
            'check_in_lng' => $validated['longitude'],
            'check_in_photo' => $photoPath,
            'check_in_status' => $status,
            'late_minutes' => $lateMinutes,
            'used_grace_tolerance' => $usedGrace,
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

        $result = DB::transaction(function () use ($user, $today, $payload): array {
            User::whereKey($user->id)->lockForUpdate()->first();

            $existing = Attendance::where('user_id', $user->id)
                ->whereDate('date', $today)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->approval_status !== 'rejected') {
                return ['duplicate' => true, 'resubmit' => false];
            }

            if ($existing) {
                foreach ([$existing->check_in_photo, $existing->check_out_photo] as $oldPhoto) {
                    if ($oldPhoto) {
                        Storage::disk('public')->delete($oldPhoto);
                    }
                }
                OvertimeRequest::where('attendance_id', $existing->id)
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'rejected',
                        'review_note' => 'Dibatalkan otomatis karena check-in ulang.',
                    ]);
                $existing->update($payload);

                return ['duplicate' => false, 'resubmit' => true];
            }

            Attendance::create(array_merge([
                'user_id' => $user->id,
                'date' => $today->toDateString(),
            ], $payload));

            return ['duplicate' => false, 'resubmit' => false];
        });

        if ($result['duplicate']) {
            Storage::disk('public')->delete($photoPath);

            return back()->withErrors(['attendance' => 'Anda sudah melakukan Check-in hari ini.']);
        }

        $isResubmit = $result['resubmit'];

        $statusLabel = $status === 'on_time'
            ? 'Tepat Waktu'
            : "Terlambat {$lateMinutes} menit";

        $messagePrefix = $isResubmit ? 'Check-in ulang berhasil dikirim' : 'Check-in berhasil';

        return back()->with('success', "{$messagePrefix} pukul {$now->format('H:i')} WIB ({$statusLabel}).");
    }

    public function checkOut(Request $request): RedirectResponse
    {
        $user = $request->user()->load(['workPolicy', 'officeLocation']);
        $policy = $user->workPolicy ?? WorkPolicy::first();
        $office = $user->officeLocation ?? OfficeLocation::where('is_active', true)->first();

        $isOvertime = $request->boolean('is_overtime');
        if ($isOvertime && ! in_array($user->role, ['magang', 'freelancer'], true)) {
            return back()->withErrors(['overtime' => 'Pengajuan lembur hanya tersedia untuk Magang Hub dan Freelancer.']);
        }

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'logbook_note' => [($policy?->require_logbook ?? true) ? 'required' : 'nullable', 'string', 'max:2000'],
            'photo_data' => ['required', 'string'],
            'overtime_end_time' => [$isOvertime ? 'required' : 'nullable', 'date_format:H:i'],
            'overtime_supervisor_name' => ['nullable', 'string', 'max:120'],
            'overtime_reason' => [$isOvertime ? 'required' : 'nullable', 'string', 'max:1000'],
        ]);

        $today = Carbon::today();
        $attendance = Attendance::where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        if (! $attendance) {
            return back()->withErrors(['attendance' => 'Anda belum melakukan Check-in hari ini.']);
        }

        if ($attendance->approval_status === 'rejected') {
            return back()->withErrors(['attendance' => 'Check-in Anda ditolak admin. Silakan kirim check-in ulang terlebih dahulu.']);
        }

        if ($attendance->check_out_at) {
            return back()->withErrors(['attendance' => 'Anda sudah melakukan Check-out hari ini.']);
        }

        if (($policy?->require_gps_radius ?? true) && $office) {
            $distance = $this->calculateDistanceMeters(
                $office->latitude,
                $office->longitude,
                (float) $validated['latitude'],
                (float) $validated['longitude'],
            );

            if ($distance > $office->radius_meters) {
                return back()->withErrors([
                    'location' => "Anda berada {$distance}m dari {$office->name} (batas radius {$office->radius_meters}m).",
                ]);
            }
        }

        $photoPath = $this->storeAttendancePhoto($validated['photo_data'], 'out');
        if (! $photoPath) {
            return back()->withErrors(['photo' => 'Foto selfie kamera wajib diambil langsung sebelum Check-out.']);
        }

        $now = now();
        $overtimeStart = $today->copy()->setTimeFromTimeString($policy?->end_time ?? '17:00:00');
        $overtimeMinutes = 0;
        $effectiveOvertimeEnd = null;

        if ($isOvertime) {
            if ($now->lte($overtimeStart)) {
                return back()->withErrors(['overtime_end_time' => 'Pengajuan lembur hanya dapat dilakukan setelah jam pulang kantor ('.$overtimeStart->format('H:i').' WIB).']);
            }

            $requestedEnd = Carbon::createFromFormat('Y-m-d H:i', $today->toDateString().' '.$validated['overtime_end_time']);
            if ($requestedEnd->lte($overtimeStart)) {
                return back()->withErrors(['overtime_end_time' => 'Jam akhir lembur harus lebih dari jam pulang kantor ('.$overtimeStart->format('H:i').' WIB).']);
            }

            if ($requestedEnd->gt($now->copy()->addMinutes(2))) {
                return back()->withErrors(['overtime_end_time' => 'Jam akhir lembur tidak boleh melebihi waktu check-out saat ini ('.$now->format('H:i').' WIB).']);
            }

            $maxOvertimeEnd = $today->copy()->setTime(22, 0, 0);
            if ($requestedEnd->gt($maxOvertimeEnd)) {
                return back()->withErrors(['overtime_end_time' => 'Batas maksimal lembur adalah pukul 22:00 WIB.']);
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

            return back()->withErrors(['attendance' => 'Anda sudah melakukan Check-out hari ini.']);
        }

        if ($isOvertime && $effectiveOvertimeEnd) {
            $otHours = intdiv($overtimeMinutes, 60);
            $otMins = $overtimeMinutes % 60;

            return back()->with('success', "Check-out & pengajuan lembur ({$otHours} jam {$otMins} menit) berhasil dikirim pukul {$now->format('H:i')} WIB.");
        }

        return back()->with('success', "Check-out berhasil pukul {$now->format('H:i')} WIB. Logbook tersimpan.");
    }

    public function startOvertime(Request $request, OvertimeWorkflowService $overtimeService): RedirectResponse
    {
        $user = $request->user();
        $today = Carbon::today();
        $todayAttendance = Attendance::where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        if ($err = $overtimeService->canStartOvertimeOnDate($user, $today, $todayAttendance)) {
            return back()->withErrors(['overtime' => $err]);
        }

        $planned = null;
        if ($request->filled('overtime_request_id')) {
            $planned = OvertimeRequest::where('id', (int) $request->input('overtime_request_id'))
                ->where('user_id', $user->id)
                ->whereDate('date', $today->toDateString())
                ->where('status', '!=', 'rejected')
                ->whereNull('check_in_at')
                ->firstOrFail();
        }

        $rules = [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'photo_data' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];

        if (! $planned) {
            $rules['supervisor_name'] = ['required', 'string', 'max:120'];
            $rules['reason'] = ['required', 'string', 'max:1000'];
            $rules['end_time'] = ['required', 'date_format:H:i'];
            $rules['proof_attachment'] = ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'];
        }

        $validated = $request->validate($rules);

        if ($gpsErr = $overtimeService->validateGpsRadius($user, (float) $validated['latitude'], (float) $validated['longitude'])) {
            return back()->withErrors(['location' => $gpsErr]);
        }

        $photoPath = $overtimeService->storePhoto($request, 'photo', 'photo_data', 'overtime-photos', 'ot-in');
        if (! $photoPath) {
            return back()->withErrors(['photo_data' => 'Foto selfie mulai lembur wajib diambil langsung dari kamera.']);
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
        } else {
            $proofPath = $overtimeService->storeProofAttachment($request, 'proof_attachment');
            OvertimeRequest::create([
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

        return back()->with('success', "Lembur dimulai pukul {$now->format('H:i')} WIB. Jangan lupa foto & GPS saat selesai lembur.");
    }

    public function finishOvertime(Request $request, OvertimeRequest $overtimeRequest, OvertimeWorkflowService $overtimeService): RedirectResponse
    {
        $user = $request->user();
        abort_if($overtimeRequest->user_id !== $user->id, 403);

        if ($overtimeRequest->status === 'rejected') {
            return back()->withErrors(['overtime' => 'Pengajuan lembur yang sudah ditolak tidak dapat diselesaikan.']);
        }

        if (! $overtimeRequest->check_in_at) {
            return back()->withErrors(['overtime' => 'Lembur belum dimulai dengan foto & GPS.']);
        }

        if ($overtimeRequest->check_out_at) {
            return back()->withErrors(['overtime' => 'Lembur ini sudah diselesaikan sebelumnya.']);
        }

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'photo_data' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ($gpsErr = $overtimeService->validateGpsRadius($user, (float) $validated['latitude'], (float) $validated['longitude'])) {
            return back()->withErrors(['location' => $gpsErr]);
        }

        $photoPath = $overtimeService->storePhoto($request, 'photo', 'photo_data', 'overtime-photos', 'ot-out');
        if (! $photoPath) {
            return back()->withErrors(['photo_data' => 'Foto selfie selesai lembur wajib diambil langsung dari kamera.']);
        }

        $now = now();
        $actualMinutes = DB::transaction(function () use ($overtimeRequest, $validated, $photoPath, $now): ?int {
            $locked = OvertimeRequest::whereKey($overtimeRequest->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'rejected' || ! $locked->check_in_at || $locked->check_out_at) {
                return null;
            }

            $minutes = max(1, (int) $locked->check_in_at->diffInMinutes($now));
            $locked->update([
                'check_out_at' => $now,
                'check_out_lat' => $validated['latitude'],
                'check_out_lng' => $validated['longitude'],
                'check_out_photo' => $photoPath,
                'overtime_minutes' => $minutes,
            ]);

            return $minutes;
        });

        if ($actualMinutes === null) {
            Storage::disk('public')->delete($photoPath);

            return back()->withErrors(['overtime' => 'Lembur ini sudah diselesaikan atau ditolak.']);
        }

        $hrs = intdiv($actualMinutes, 60);
        $mins = $actualMinutes % 60;

        return back()->with('success', "Selesai lembur pukul {$now->format('H:i')} WIB (durasi aktual {$hrs} jam {$mins} menit). Menunggu persetujuan Admin untuk masuk rekap.");
    }

    private function storeAttendancePhoto(?string $base64Data, string $prefix): ?string
    {
        return app(ImageCompressionService::class)->storeBase64Image($base64Data, 'attendance-photos', $prefix);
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
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\OfficeLocation;
use App\Models\User;
use App\Models\WorkPolicy;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $date = $request->get('date', now()->toDateString());
        $role = $request->get('role');
        $status = $request->get('status');
        $search = $request->get('search');

        $query = Attendance::with(['user', 'officeLocation'])
            ->when($date, fn ($q) => $q->whereDate('date', $date))
            ->when($role, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('role', $role)))
            ->when($status, fn ($q) => $q->where('check_in_status', $status))
            ->when($search, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")))
            ->orderByDesc('date')
            ->orderByDesc('check_in_at');

        $attendances = $query->paginate(25)->withQueryString();
        $participants = User::whereIn('role', ['pkl', 'magang', 'freelancer'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        return view('admin.attendances.index', compact('attendances', 'participants', 'date', 'role', 'status', 'search'));
    }

    public function storeManual(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'date' => ['required', 'date'],
            'check_in_time' => ['required', 'date_format:H:i'],
            'check_out_time' => ['nullable', 'date_format:H:i', 'after:check_in_time'],
            'logbook_note' => ['nullable', 'string', 'max:2000'],
            'approval_note' => ['nullable', 'string', 'max:500'],
        ], [
            'check_out_time.after' => 'Jam pulang harus lebih akhir dari jam masuk.',
        ]);

        $targetUser = User::with(['workPolicy', 'officeLocation'])->findOrFail($validated['user_id']);
        if (! $targetUser->isWorker()) {
            return back()->withErrors(['user_id' => 'Kehadiran manual hanya dapat ditambahkan untuk peserta (PKL, Magang Hub, Freelancer).']);
        }

        $dateBase = Carbon::parse($validated['date'])->startOfDay();
        $dateStr = $dateBase->toDateString();
        $policy = $targetUser->workPolicy ?? WorkPolicy::first();
        $office = $targetUser->officeLocation ?? OfficeLocation::where('is_active', true)->first();

        $checkInAt = Carbon::createFromFormat('Y-m-d H:i', $dateStr.' '.$validated['check_in_time']);
        $checkOutAt = ! empty($validated['check_out_time'])
            ? Carbon::createFromFormat('Y-m-d H:i', $dateStr.' '.$validated['check_out_time'])
            : null;

        $startTime = LeaveRequest::effectiveCheckInStartTime(
            $targetUser->id,
            $dateBase,
            $policy?->start_time ?? '08:00:00'
        );
        $onTimeCutoff = $startTime->copy()->addSeconds(59);

        if ($checkInAt->lte($onTimeCutoff)) {
            $checkInStatus = 'on_time';
            $lateMinutes = 0;
        } else {
            $checkInStatus = 'late';
            $lateMinutes = max(1, (int) $startTime->diffInMinutes($checkInAt));
        }

        $workDurationMinutes = null;
        if ($checkOutAt) {
            $regularStart = $dateBase->copy()->setTimeFromTimeString($policy?->start_time ?? '08:00:00');
            $regularEndLimit = $dateBase->copy()->setTimeFromTimeString($policy?->end_time ?? '17:00:00');
            $effectiveStart = $checkInAt->gt($regularStart) ? $checkInAt : $regularStart;
            $effectiveEnd = $checkOutAt->gt($regularEndLimit) ? $regularEndLimit : $checkOutAt;
            $workDurationMinutes = $effectiveEnd->gt($effectiveStart)
                ? min(540, (int) $effectiveStart->diffInMinutes($effectiveEnd))
                : 0;
        }

        $created = DB::transaction(function () use ($request, $targetUser, $dateStr, $office, $checkInAt, $checkOutAt, $checkInStatus, $lateMinutes, $workDurationMinutes, $validated): bool {
            User::whereKey($targetUser->id)->lockForUpdate()->first();

            $existing = Attendance::where('user_id', $targetUser->id)
                ->whereDate('date', $dateStr)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->approval_status !== 'rejected') {
                return false;
            }

            $payload = [
                'office_location_id' => $office?->id,
                'work_mode' => 'wfo',
                'check_in_at' => $checkInAt,
                'check_in_lat' => $office?->latitude,
                'check_in_lng' => $office?->longitude,
                'check_in_status' => $checkInStatus,
                'late_minutes' => $lateMinutes,
                'used_grace_tolerance' => false,
                'check_out_at' => $checkOutAt,
                'check_out_lat' => $checkOutAt ? $office?->latitude : null,
                'check_out_lng' => $checkOutAt ? $office?->longitude : null,
                'checkout_approval_status' => $checkOutAt ? 'approved' : null,
                'checkout_approved_by' => $checkOutAt ? $request->user()->id : null,
                'checkout_approved_at' => $checkOutAt ? now() : null,
                'checkout_approval_note' => $checkOutAt ? (trim((string) ($validated['approval_note'] ?? '')) ?: 'Ditambahkan manual oleh Admin.') : null,
                'work_duration_minutes' => $workDurationMinutes,
                'logbook_note' => trim((string) ($validated['logbook_note'] ?? '')) ?: null,
                'approval_status' => 'approved',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'approval_note' => trim((string) ($validated['approval_note'] ?? '')) ?: 'Ditambahkan manual oleh Admin.',
            ];

            if ($existing) {
                $existing->update($payload);
            } else {
                Attendance::create(array_merge([
                    'user_id' => $targetUser->id,
                    'date' => $dateStr,
                ], $payload));
            }

            return true;
        });

        if (! $created) {
            return back()->withErrors([
                'attendance' => "{$targetUser->name} sudah memiliki data kehadiran pada tanggal {$dateBase->translatedFormat('d M Y')}. Gunakan fitur edit jam jika ingin mengubahnya.",
            ]);
        }

        return back()->with('success', "Kehadiran manual untuk {$targetUser->name} ({$dateBase->translatedFormat('d M Y')}) berhasil ditambahkan.");
    }

    public function show(Attendance $attendance): View
    {
        $attendance->load(['user.workPolicy', 'officeLocation', 'approver', 'checkoutApprover']);

        $office = $attendance->officeLocation
            ?? $attendance->user->officeLocation
            ?? OfficeLocation::where('is_active', true)->first();

        $checkInDistanceMeters = null;
        $checkOutDistanceMeters = null;

        if ($office && $attendance->check_in_lat !== null && $attendance->check_in_lng !== null) {
            $checkInDistanceMeters = $this->calculateDistanceMeters(
                $office->latitude,
                $office->longitude,
                $attendance->check_in_lat,
                $attendance->check_in_lng,
            );
        }

        if ($office && $attendance->check_out_lat !== null && $attendance->check_out_lng !== null) {
            $checkOutDistanceMeters = $this->calculateDistanceMeters(
                $office->latitude,
                $office->longitude,
                $attendance->check_out_lat,
                $attendance->check_out_lng,
            );
        }

        return view('admin.attendances.show', compact(
            'attendance',
            'office',
            'checkInDistanceMeters',
            'checkOutDistanceMeters'
        ));
    }

    public function updateTimes(Request $request, Attendance $attendance): RedirectResponse
    {
        $editField = $request->input('edit_field', 'both');
        if (! in_array($editField, ['in', 'out', 'both'], true)) {
            $editField = 'both';
        }

        $validated = $request->validate([
            'edit_field' => ['nullable', 'in:in,out,both'],
            'check_in_time' => [$editField === 'out' ? 'nullable' : 'required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'check_out_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
        ], [
            'check_in_time.required' => 'Jam masuk wajib diisi.',
            'check_in_time.regex' => 'Format jam masuk harus HH:MM.',
            'check_out_time.regex' => 'Format jam keluar harus HH:MM.',
        ]);

        $attendance->load('user.workPolicy');
        $policy = $attendance->user?->workPolicy ?? WorkPolicy::first();
        $dateBase = $attendance->date->copy();

        $newCheckIn = $attendance->check_in_at?->copy();
        if ($editField !== 'out') {
            $checkInStr = strlen($validated['check_in_time']) === 5
                ? $validated['check_in_time'].':00'
                : $validated['check_in_time'];
            $newCheckIn = $dateBase->copy()->setTimeFromTimeString($checkInStr);
        }

        $newCheckOut = $attendance->check_out_at?->copy();
        if ($editField !== 'in') {
            $rawCheckOut = trim((string) ($validated['check_out_time'] ?? ''));
            if ($rawCheckOut !== '') {
                $checkOutStr = strlen($rawCheckOut) === 5 ? $rawCheckOut.':00' : $rawCheckOut;
                $newCheckOut = $dateBase->copy()->setTimeFromTimeString($checkOutStr);
            } else {
                $newCheckOut = null;
            }
        }

        if ($newCheckIn && $newCheckOut && $newCheckOut->lt($newCheckIn)) {
            return back()->withErrors([
                'check_out_time' => 'Jam keluar tidak boleh lebih awal dari jam masuk.',
            ]);
        }

        $startTime = \App\Models\LeaveRequest::effectiveCheckInStartTime(
            $attendance->user_id,
            $dateBase,
            $policy?->start_time ?? '08:00:00'
        );
        $onTimeCutoff = $startTime->copy()->addSeconds(59);

        if ($newCheckIn) {
            if ($newCheckIn->lte($onTimeCutoff)) {
                $checkInStatus = 'on_time';
                $lateMinutes = 0;
            } else {
                $checkInStatus = 'late';
                $lateMinutes = max(1, (int) $startTime->diffInMinutes($newCheckIn));
            }
        } else {
            $checkInStatus = $attendance->check_in_status ?? 'on_time';
            $lateMinutes = (int) ($attendance->late_minutes ?? 0);
        }

        $workDurationMinutes = ($newCheckIn && $newCheckOut)
            ? max(0, (int) $newCheckIn->diffInMinutes($newCheckOut))
            : null;

        $now = now();
        $updatePayload = [
            'check_in_at' => $newCheckIn,
            'check_out_at' => $newCheckOut,
            'check_in_status' => $checkInStatus,
            'late_minutes' => $lateMinutes,
            'used_grace_tolerance' => false,
            'work_duration_minutes' => $workDurationMinutes,
            'times_edited_at' => $now,
        ];

        if ($editField === 'in' || $editField === 'both') {
            $updatePayload['check_in_edited_at'] = $now;
        }
        if ($editField === 'out' || $editField === 'both') {
            $updatePayload['check_out_edited_at'] = $now;
        }

        $attendance->update($updatePayload);

        return back()->with('success', 'Jam presensi berhasil diperbarui; keterlambatan dan durasi kerja telah disesuaikan otomatis.');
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

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\OfficeLocation;
use App\Models\WorkPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        return view('admin.attendances.index', compact('attendances', 'date', 'role', 'status', 'search'));
    }

    public function show(Attendance $attendance): View
    {
        $attendance->load(['user.workPolicy', 'officeLocation', 'approver']);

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

        if ($newCheckIn && $newCheckIn->lte($onTimeCutoff)) {
            $checkInStatus = 'on_time';
            $lateMinutes = 0;
        } else {
            $checkInStatus = 'late';
            $lateMinutes = $newCheckIn ? max(1, (int) $startTime->diffInMinutes($newCheckIn)) : 0;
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

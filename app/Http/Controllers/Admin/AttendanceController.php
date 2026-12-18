<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\OfficeLocation;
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

        $attendances = $query->limit(15)->get();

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

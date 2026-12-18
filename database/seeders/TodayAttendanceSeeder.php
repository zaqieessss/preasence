<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\OfficeLocation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class TodayAttendanceSeeder extends Seeder
{
    public function run(): void
    {
        $today = Carbon::today();
        $office = OfficeLocation::where('is_active', true)->first() ?? OfficeLocation::first();
        $admin = User::where('role', 'admin')->first();
        $users = User::whereIn('role', ['pkl', 'magang', 'freelancer'])->orderBy('id')->get();

        foreach ($users as $idx => $u) {
            $isLate = ($idx % 5 === 0);
            $lateMin = $isLate ? (4 + ($idx % 22)) : 0;
            $checkIn = $isLate
                ? $today->copy()->setTime(8, 0)->addMinutes($lateMin)
                : $today->copy()->setTime(7, 40 + ($idx % 19));
            $approval = ($idx % 8 === 0) ? 'pending' : 'approved';

            $existing = Attendance::where('user_id', $u->id)
                ->whereDate('date', $today->toDateString())
                ->first();

            $payload = [
                'office_location_id' => $office?->id,
                'work_mode' => 'wfo',
                'check_in_at' => $checkIn,
                'check_in_lat' => ($office?->latitude ?? -7.7853706) + 0.00001,
                'check_in_lng' => ($office?->longitude ?? 110.4473953) + 0.00001,
                'check_in_status' => $isLate ? 'late' : 'on_time',
                'late_minutes' => $lateMin,
                'used_grace_tolerance' => false,
                'approval_status' => $approval,
                'approved_by' => $approval === 'approved' ? $admin?->id : null,
                'approved_at' => $approval === 'approved' ? $checkIn->copy()->addMinutes(5) : null,
            ];

            if ($existing) {
                $existing->update($payload);
            } else {
                Attendance::create(array_merge([
                    'user_id' => $u->id,
                    'date' => $today->toDateString(),
                ], $payload));
            }
        }
    }
}

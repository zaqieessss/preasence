<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\OfficeLocation;
use App\Models\OvertimeRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class OvertimeDummySeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();
        $office = OfficeLocation::where('is_active', true)->first() ?? OfficeLocation::first();

        $eligibleUsers = User::whereIn('role', ['magang', 'freelancer'])
            ->orderBy('id')
            ->limit(18)
            ->get();

        $reasons = [
            'Menyelesaikan deployment modul baru dan pengujian integrasi API.',
            'Finalisasi desain UI/UX serta revisi aset kampanye klien.',
            'Perbaikan bug prioritas dan optimasi query laporan bulanan.',
            'Menyiapkan materi presentasi sprint review bersama tim.',
            'Penyesuaian fitur validasi GPS dan dokumentasi teknis.',
        ];

        $durations = [90, 120, 150, 180, 210]; // 1h30m .. 3h30m (end 18:30 .. 20:30 <= 22:00)

        foreach ($eligibleUsers as $idx => $user) {
            // 1. Seed 2 approved overtime records earlier in December 2026 & November 2026
            $pastAttendances = Attendance::where('user_id', $user->id)
                ->whereDate('date', '<', Carbon::today()->toDateString())
                ->orderByDesc('date')
                ->limit(3)
                ->get();

            foreach ($pastAttendances as $aIdx => $att) {
                if (OvertimeRequest::where('attendance_id', $att->id)->exists()) {
                    continue;
                }

                $minutes = $durations[($idx + $aIdx) % count($durations)];
                $start = $att->date->copy()->setTime(17, 0);
                $end = $start->copy()->addMinutes($minutes);

                OvertimeRequest::create([
                    'user_id' => $user->id,
                    'attendance_id' => $att->id,
                    'date' => $att->date->toDateString(),
                    'start_time' => '17:00:00',
                    'end_time' => $end->format('H:i:s'),
                    'overtime_minutes' => $minutes,
                    'reason' => $reasons[($idx + $aIdx) % count($reasons)],
                    'check_out_at' => $end,
                    'check_out_lat' => ($office?->latitude ?? -7.7853706) + 0.00001,
                    'check_out_lng' => ($office?->longitude ?? 110.4473953) + 0.00001,
                    'status' => 'approved',
                    'reviewed_by' => $admin?->id,
                    'reviewed_at' => $end->copy()->addMinutes(10),
                ]);
            }

            // 2. Seed 6 pending overtime requests for today (2026-12-16) for approval testing
            if ($idx < 6) {
                $today = Carbon::today();
                $todayAtt = Attendance::where('user_id', $user->id)
                    ->whereDate('date', $today->toDateString())
                    ->first();

                if ($todayAtt && ! OvertimeRequest::where('attendance_id', $todayAtt->id)->exists()) {
                    $minutes = $durations[$idx % count($durations)];
                    $end = $today->copy()->setTime(17, 0)->addMinutes($minutes);

                    $todayAtt->update([
                        'check_out_at' => $end,
                        'check_out_lat' => ($office?->latitude ?? -7.7853706) + 0.00001,
                        'check_out_lng' => ($office?->longitude ?? 110.4473953) + 0.00001,
                        'work_duration_minutes' => $todayAtt->check_in_at
                            ? (int) $todayAtt->check_in_at->diffInMinutes($today->copy()->setTime(17, 0))
                            : 540,
                        'logbook_note' => 'Menyelesaikan target harian dan lanjut lembur.',
                    ]);

                    OvertimeRequest::create([
                        'user_id' => $user->id,
                        'attendance_id' => $todayAtt->id,
                        'date' => $today->toDateString(),
                        'start_time' => '17:00:00',
                        'end_time' => $end->format('H:i:s'),
                        'overtime_minutes' => $minutes,
                        'reason' => $reasons[$idx % count($reasons)],
                        'check_out_at' => $end,
                        'check_out_lat' => ($office?->latitude ?? -7.7853706) + 0.00001,
                        'check_out_lng' => ($office?->longitude ?? 110.4473953) + 0.00001,
                        'status' => 'pending',
                    ]);
                }
            }
        }
    }
}

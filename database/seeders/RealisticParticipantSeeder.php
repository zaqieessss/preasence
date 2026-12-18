<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\OfficeLocation;
use App\Models\User;
use App\Models\WorkPolicy;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RealisticParticipantSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();
        $policy = WorkPolicy::first();
        $office = OfficeLocation::where('is_active', true)->first() ?? OfficeLocation::first();

        // Remove all non-admin users and their attendance/leave/correction records
        User::where('role', '!=', 'admin')->delete();

        $participants = [
            ['name' => 'Budi Santoso', 'email' => 'budi.santoso@edrea.co.id', 'phone' => '081328100101', 'role' => 'pkl', 'inst' => 'SMK Negeri 2 Yogyakarta', 'profile' => 'diligent'],
            ['name' => 'Siti Rahmawati', 'email' => 'siti.rahmawati@edrea.co.id', 'phone' => '081328100102', 'role' => 'pkl', 'inst' => 'SMK Negeri 1 Bantul', 'profile' => 'grace_user'],
            ['name' => 'Dimas Pratama', 'email' => 'dimas.pratama@edrea.co.id', 'phone' => '081328100103', 'role' => 'pkl', 'inst' => 'SMK Muhammadiyah 1 Sleman', 'profile' => 'late_prone'],
            ['name' => 'Nabila Putri Azzahra', 'email' => 'nabila.putri@edrea.co.id', 'phone' => '081328100104', 'role' => 'magang', 'inst' => 'Universitas Gadjah Mada', 'profile' => 'diligent'],
            ['name' => 'Rizky Aditya Nugroho', 'email' => 'rizky.aditya@edrea.co.id', 'phone' => '081328100105', 'role' => 'magang', 'inst' => 'Universitas Negeri Yogyakarta', 'profile' => 'sick_leave'],
            ['name' => 'Aulia Kusuma Dewi', 'email' => 'aulia.kusuma@edrea.co.id', 'phone' => '081328100106', 'role' => 'magang', 'inst' => 'UPN Veteran Yogyakarta', 'profile' => 'permit_leave'],
            ['name' => 'Fajar Ramadhan', 'email' => 'fajar.ramadhan@edrea.co.id', 'phone' => '081328100107', 'role' => 'magang', 'inst' => 'Universitas Ahmad Dahlan', 'profile' => 'alpha_one'],
            ['name' => 'Andika Wijaya', 'email' => 'andika.wijaya@edrea.co.id', 'phone' => '081328100108', 'role' => 'freelancer', 'inst' => 'UI/UX & Frontend', 'profile' => 'diligent'],
            ['name' => 'Clarissa Maharani', 'email' => 'clarissa.maharani@edrea.co.id', 'phone' => '081328100109', 'role' => 'freelancer', 'inst' => 'Digital Marketing', 'profile' => 'grace_user'],
            ['name' => 'Hendra Kurniawan', 'email' => 'hendra.kurniawan@edrea.co.id', 'phone' => '081328100110', 'role' => 'freelancer', 'inst' => 'Fullstack Laravel', 'profile' => 'late_prone'],
        ];

        $holidayDates = Holiday::where('type', 'holiday')
            ->pluck('date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->toArray();

        $logbookSamples = [
            'Mengerjakan slicing UI halaman dashboard admin & integrasi API.',
            'Melakukan testing fitur presensi GPS dan perbaikan bug validasi.',
            'Menyusun konten kampanye media sosial dan laporan mingguan.',
            'Optimasi query database serta dokumentasi endpoint REST API.',
            'Koordinasi desain komponen antarmuka bersama tim produk.',
        ];

        // Seed 1 full month (November 2026) + current month up to today (1-15 Dec 2026)
        $periods = [
            [Carbon::create(2026, 11, 1), Carbon::create(2026, 11, 30)],
            [Carbon::create(2026, 12, 1), Carbon::today()],
        ];

        foreach ($participants as $idx => $p) {
            $user = User::create([
                'name' => $p['name'],
                'email' => $p['email'],
                'phone' => $p['phone'],
                'password' => Hash::make('password123'),
                'role' => $p['role'],
                'institution_or_division' => $p['inst'],
                'work_policy_id' => $policy?->id,
                'office_location_id' => $office?->id,
                'is_active' => true,
            ]);

            foreach ($periods as [$start, $end]) {
                $workdayIndex = 0;

                foreach (CarbonPeriod::create($start, $end) as $day) {
                    $dateStr = $day->toDateString();
                    if (in_array($day->dayOfWeekIso, [6, 7], true) || in_array($dateStr, $holidayDates, true)) {
                        continue;
                    }

                    $workdayIndex++;

                    // Handle sick / permit / alpha days realistically
                    if ($p['profile'] === 'sick_leave' && in_array($workdayIndex, [4, 5], true)) {
                        if ($workdayIndex === 4) {
                            LeaveRequest::create([
                                'user_id' => $user->id,
                                'type' => 'sick',
                                'start_date' => $dateStr,
                                'end_date' => $day->copy()->addDay()->toDateString(),
                                'reason' => 'Demam dan flu, istirahat sesuai anjuran dokter.',
                                'status' => 'approved',
                                'reviewed_by' => $admin?->id,
                                'reviewed_at' => $day->copy()->setTime(9, 0),
                            ]);
                        }
                        continue;
                    }

                    if ($p['profile'] === 'permit_leave' && $workdayIndex === 7) {
                        LeaveRequest::create([
                            'user_id' => $user->id,
                            'type' => 'permit',
                            'start_date' => $dateStr,
                            'end_date' => $dateStr,
                            'reason' => 'Keperluan bimbingan / ujian di kampus.',
                            'status' => 'approved',
                            'reviewed_by' => $admin?->id,
                            'reviewed_at' => $day->copy()->setTime(8, 30),
                        ]);
                        continue;
                    }

                    if ($p['profile'] === 'alpha_one' && $workdayIndex === 9) {
                        continue;
                    }

                    // Determine check-in status & time
                    $status = 'on_time';
                    $lateMinutes = 0;
                    $usedGrace = false;
                    $checkInAt = $day->copy()->setTime(7, 45 + ($idx % 12));

                    if ($p['profile'] === 'grace_user' && in_array($workdayIndex % 5, [2, 4], true)) {
                        $status = 'grace';
                        $usedGrace = true;
                        $checkInAt = $day->copy()->setTime(8, 7 + ($workdayIndex % 6));
                    } elseif ($p['profile'] === 'late_prone' && $workdayIndex % 4 === 0) {
                        $status = 'late';
                        $lateMinutes = 18 + (($workdayIndex * 3) % 25);
                        $checkInAt = $day->copy()->setTime(8, 0)->addMinutes($lateMinutes);
                    }

                    $checkOutAt = $day->copy()->setTime(17, 2 + (($idx + $workdayIndex) % 15));
                    $duration = (int) $checkInAt->diffInMinutes($checkOutAt);

                    Attendance::create([
                        'user_id' => $user->id,
                        'office_location_id' => $office?->id,
                        'date' => $dateStr,
                        'work_mode' => 'wfo',
                        'check_in_at' => $checkInAt,
                        'check_in_lat' => ($office?->latitude ?? -7.7853706) + 0.00001,
                        'check_in_lng' => ($office?->longitude ?? 110.4473953) + 0.00001,
                        'check_in_status' => $status,
                        'late_minutes' => $lateMinutes,
                        'used_grace_tolerance' => $usedGrace,
                        'approval_status' => 'approved',
                        'approved_by' => $admin?->id,
                        'approved_at' => $checkInAt->copy()->addMinutes(15),
                        'check_out_at' => $checkOutAt,
                        'check_out_lat' => ($office?->latitude ?? -7.7853706) + 0.00001,
                        'check_out_lng' => ($office?->longitude ?? 110.4473953) + 0.00001,
                        'work_duration_minutes' => $duration,
                        'logbook_note' => $logbookSamples[($idx + $workdayIndex) % count($logbookSamples)],
                    ]);
                }
            }
        }
    }
}

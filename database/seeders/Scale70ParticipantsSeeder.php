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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class Scale70ParticipantsSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();
        $policy = WorkPolicy::first();
        $office = OfficeLocation::where('is_active', true)->first() ?? OfficeLocation::first();

        $firstNames = [
            'Aditya', 'Agung', 'Ahmad', 'Aisyah', 'Aldi', 'Alif', 'Amelia', 'Ananda', 'Angga', 'Anisa',
            'Arif', 'Ayu', 'Bagas', 'Bayu', 'Bella', 'Cahya', 'Daffa', 'Danang', 'Dea', 'Dedi',
            'Desi', 'Dewi', 'Dian', 'Dika', 'Dina', 'Dwi', 'Eka', 'Eko', 'Elsa', 'Endah',
            'Erlangga', 'Fadhil', 'Fahmi', 'Farah', 'Farhan', 'Fauzan', 'Febri', 'Fitri', 'Galih', 'Gita',
            'Hadi', 'Hafiz', 'Hana', 'Hanif', 'Hasan', 'Hesti', 'Ihsan', 'Ilham', 'Indah', 'Indra',
            'Intan', 'Iqbal', 'Irfan', 'Ivan', 'Joko', 'Kartika', 'Kevin', 'Kiki', 'Laila', 'Laras',
            'Lestari', 'Lutfi', 'Maulana', 'Mega', 'Mila', 'Muhammad', 'Mutiara', 'Nadia', 'Naufal', 'Nisa',
        ];

        $lastNames = [
            'Pratama', 'Saputra', 'Wijaya', 'Kusuma', 'Hidayat', 'Nugroho', 'Santoso', 'Setiawan', 'Purnama', 'Ramadhan',
            'Maulida', 'Azzahra', 'Permana', 'Firdaus', 'Kurniawan', 'Utami', 'Rahayu', 'Wulandari', 'Susanto', 'Hakim',
            'Firmansyah', 'Anggraini', 'Puspita', 'Suryadi', 'Handayani', 'Prasetyo', 'Mulyani', 'Budiman', 'Siregar', 'Nasution',
        ];

        $roles = ['pkl', 'magang', 'freelancer'];
        $institutions = [
            'pkl' => ['SMK Negeri 2 Yogyakarta', 'SMK Negeri 1 Bantul', 'SMK Negeri 3 Yogyakarta', 'SMK Muhammadiyah 1 Sleman', 'SMK Telkom Yogyakarta'],
            'magang' => ['Universitas Gadjah Mada', 'Universitas Negeri Yogyakarta', 'UPN Veteran Yogyakarta', 'Universitas Ahmad Dahlan', 'Universitas Islam Indonesia'],
            'freelancer' => ['UI/UX & Frontend', 'Backend Laravel', 'Digital Marketing', 'Graphic Design', 'QA & Testing'],
        ];
        $profiles = ['diligent', 'diligent', 'grace_user', 'late_prone', 'sick_leave', 'permit_leave', 'alpha_one'];

        $holidayDates = Holiday::where('type', 'holiday')
            ->pluck('date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->toArray();

        $logbookSamples = [
            'Menyelesaikan implementasi modul presensi dan validasi API.',
            'Melakukan pengujian fitur dashboard dan perbaikan tampilan responsif.',
            'Menyusun materi publikasi digital dan rekap data mingguan.',
            'Optimasi performa query database serta dokumentasi teknis.',
            'Kolaborasi desain antarmuka dan evaluasi sprint mingguan.',
        ];

        $periods = [
            [Carbon::create(2026, 11, 1), Carbon::create(2026, 11, 30)],
            [Carbon::create(2026, 12, 1), Carbon::today()],
        ];

        $passwordHash = Hash::make('password123');
        $now = now();

        DB::transaction(function () use (
            $firstNames,
            $lastNames,
            $roles,
            $institutions,
            $profiles,
            $holidayDates,
            $logbookSamples,
            $periods,
            $passwordHash,
            $now,
            $admin,
            $policy,
            $office
        ): void {
            $attendanceRows = [];
            $leaveRows = [];

            for ($i = 0; $i < 70; $i++) {
                $first = $firstNames[$i % count($firstNames)];
                $last = $lastNames[($i * 7 + 3) % count($lastNames)];
                $fullName = "{$first} {$last}";
                $email = strtolower($first.'.'.$last.'.'.($i + 11).'@edrea.co.id');
                $role = $roles[$i % count($roles)];
                $instList = $institutions[$role];
                $inst = $instList[$i % count($instList)];
                $profile = $profiles[$i % count($profiles)];

                $user = User::updateOrCreate(
                    ['email' => $email],
                    [
                        'name' => $fullName,
                        'phone' => sprintf('08132820%04d', $i + 1),
                        'password' => $passwordHash,
                        'role' => $role,
                        'institution_or_division' => $inst,
                        'work_policy_id' => $policy?->id,
                        'office_location_id' => $office?->id,
                        'is_active' => true,
                    ]
                );

                // Avoid duplicating if re-run
                Attendance::where('user_id', $user->id)->delete();
                LeaveRequest::where('user_id', $user->id)->delete();

                foreach ($periods as [$start, $end]) {
                    $workdayIndex = 0;

                    foreach (CarbonPeriod::create($start, $end) as $day) {
                        $dateStr = $day->toDateString();
                        if (in_array($day->dayOfWeekIso, [6, 7], true) || in_array($dateStr, $holidayDates, true)) {
                            continue;
                        }

                        $workdayIndex++;

                        if ($profile === 'sick_leave' && in_array($workdayIndex, [4, 5], true)) {
                            if ($workdayIndex === 4) {
                                $leaveRows[] = [
                                    'user_id' => $user->id,
                                    'type' => 'sick',
                                    'start_date' => $dateStr,
                                    'end_date' => $day->copy()->addDay()->toDateString(),
                                    'reason' => 'Sakit demam, istirahat sesuai anjuran dokter.',
                                    'status' => 'approved',
                                    'reviewed_by' => $admin?->id,
                                    'reviewed_at' => $day->copy()->setTime(9, 0)->toDateTimeString(),
                                    'created_at' => $now,
                                    'updated_at' => $now,
                                ];
                            }
                            continue;
                        }

                        if ($profile === 'permit_leave' && $workdayIndex === 7) {
                            $leaveRows[] = [
                                'user_id' => $user->id,
                                'type' => 'permit',
                                'start_date' => $dateStr,
                                'end_date' => $dateStr,
                                'reason' => 'Keperluan ujian / bimbingan akademik.',
                                'status' => 'approved',
                                'reviewed_by' => $admin?->id,
                                'reviewed_at' => $day->copy()->setTime(8, 30)->toDateTimeString(),
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                            continue;
                        }

                        if ($profile === 'alpha_one' && $workdayIndex === 9) {
                            continue;
                        }

                        $status = 'on_time';
                        $lateMinutes = 0;
                        $usedGrace = false;
                        $checkInAt = $day->copy()->setTime(7, 42 + ($i % 15));

                        if ($profile === 'grace_user' && in_array($workdayIndex % 5, [2, 4], true)) {
                            $status = 'grace';
                            $usedGrace = true;
                            $checkInAt = $day->copy()->setTime(8, 6 + ($workdayIndex % 7));
                        } elseif ($profile === 'late_prone' && $workdayIndex % 4 === 0) {
                            $status = 'late';
                            $lateMinutes = 17 + (($workdayIndex * 3 + $i) % 25);
                            $checkInAt = $day->copy()->setTime(8, 0)->addMinutes($lateMinutes);
                        }

                        $checkOutAt = $day->copy()->setTime(17, 1 + (($i + $workdayIndex) % 18));
                        $duration = (int) $checkInAt->diffInMinutes($checkOutAt);

                        $attendanceRows[] = [
                            'user_id' => $user->id,
                            'office_location_id' => $office?->id,
                            'date' => $dateStr.' 00:00:00',
                            'work_mode' => 'wfo',
                            'check_in_at' => $checkInAt->toDateTimeString(),
                            'check_in_lat' => ($office?->latitude ?? -7.7853706) + 0.00001,
                            'check_in_lng' => ($office?->longitude ?? 110.4473953) + 0.00001,
                            'check_in_photo' => null,
                            'check_in_status' => $status,
                            'late_minutes' => $lateMinutes,
                            'used_grace_tolerance' => $usedGrace,
                            'approval_status' => 'approved',
                            'approved_by' => $admin?->id,
                            'approved_at' => $checkInAt->copy()->addMinutes(12)->toDateTimeString(),
                            'approval_note' => null,
                            'check_out_at' => $checkOutAt->toDateTimeString(),
                            'check_out_lat' => ($office?->latitude ?? -7.7853706) + 0.00001,
                            'check_out_lng' => ($office?->longitude ?? 110.4473953) + 0.00001,
                            'check_out_photo' => null,
                            'work_duration_minutes' => $duration,
                            'logbook_note' => $logbookSamples[($i + $workdayIndex) % count($logbookSamples)],
                            'is_corrected' => false,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }
            }

            foreach (array_chunk($leaveRows, 200) as $chunk) {
                LeaveRequest::insert($chunk);
            }

            foreach (array_chunk($attendanceRows, 200) as $chunk) {
                Attendance::insert($chunk);
            }
        });
    }
}

<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\OfficeLocation;
use App\Models\User;
use App\Models\WorkPolicy;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(IndonesianHolidaySeeder::class);

        $office = OfficeLocation::updateOrCreate(
            ['name' => 'PT Edrea Global Group - Kantor Pusat'],
            [
                'address' => 'Alamat Kantor PT Edrea Global Group (Sesuaikan Koordinat di Admin)',
                'latitude' => -6.2000000,
                'longitude' => 106.8166667,
                'radius_meters' => 100,
                'is_active' => true,
            ]
        );

        $unifiedPolicy = WorkPolicy::updateOrCreate(
            ['name' => 'Jam Kerja Kantor WFO (PKL, Magang Hub & Freelancer)'],
            [
                'work_mode' => 'wfo',
                'start_time' => '08:00:00',
                'end_time' => '17:00:00',
                'earliest_check_in_time' => '06:30:00',
                'late_tolerance_minutes' => 15,
                'weekly_grace_quota' => 2,
                'working_days' => [1, 2, 3, 4, 5],
                'require_gps_radius' => true,
                'require_logbook' => true,
                'is_flexible_hours' => false,
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@edrea.co.id'],
            [
                'name' => 'Admin PT Edrea Global Group',
                'phone' => '081200000001',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'institution_or_division' => 'HR & Manajemen',
                'is_active' => true,
            ]
        );

        $pkl = User::updateOrCreate(
            ['email' => 'pkl@edrea.co.id'],
            [
                'name' => 'Siswa PKL RPL (Demo)',
                'phone' => '081200000002',
                'password' => Hash::make('password123'),
                'role' => 'pkl',
                'institution_or_division' => 'SMK RPL',
                'work_policy_id' => $unifiedPolicy->id,
                'office_location_id' => $office->id,
                'is_active' => true,
            ]
        );

        $magang = User::updateOrCreate(
            ['email' => 'magang@edrea.co.id'],
            [
                'name' => 'Peserta Magang Hub (Demo)',
                'phone' => '081200000003',
                'password' => Hash::make('password123'),
                'role' => 'magang',
                'institution_or_division' => 'Magang Hub',
                'work_policy_id' => $unifiedPolicy->id,
                'office_location_id' => $office->id,
                'is_active' => true,
            ]
        );

        $freelancer = User::updateOrCreate(
            ['email' => 'freelancer@edrea.co.id'],
            [
                'name' => 'Freelancer (Demo)',
                'phone' => '081200000004',
                'password' => Hash::make('password123'),
                'role' => 'freelancer',
                'institution_or_division' => 'Software Development',
                'work_policy_id' => $unifiedPolicy->id,
                'office_location_id' => $office->id,
                'is_active' => true,
            ]
        );

        $today = Carbon::today();

        Attendance::updateOrCreate(
            ['user_id' => $pkl->id, 'date' => $today->toDateString()],
            [
                'office_location_id' => $office->id,
                'work_mode' => 'wfo',
                'check_in_at' => $today->copy()->setTime(7, 54),
                'check_in_lat' => -6.2000100,
                'check_in_lng' => 106.8166700,
                'check_in_status' => 'on_time',
                'late_minutes' => 0,
                'used_grace_tolerance' => false,
                'approval_status' => 'pending',
            ]
        );

        Attendance::updateOrCreate(
            ['user_id' => $magang->id, 'date' => $today->toDateString()],
            [
                'office_location_id' => $office->id,
                'work_mode' => 'wfo',
                'check_in_at' => $today->copy()->setTime(8, 11),
                'check_in_lat' => -6.2000200,
                'check_in_lng' => 106.8166500,
                'check_in_status' => 'grace',
                'late_minutes' => 0,
                'used_grace_tolerance' => true,
                'approval_status' => 'pending',
            ]
        );

        Attendance::updateOrCreate(
            ['user_id' => $freelancer->id, 'date' => $today->toDateString()],
            [
                'office_location_id' => $office->id,
                'work_mode' => 'wfo',
                'check_in_at' => $today->copy()->setTime(8, 22),
                'check_in_lat' => -6.2000150,
                'check_in_lng' => 106.8166600,
                'check_in_status' => 'late',
                'late_minutes' => 22,
                'used_grace_tolerance' => false,
                'approval_status' => 'pending',
            ]
        );
    }
}

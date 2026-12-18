<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\OfficeLocation;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Models\WorkPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SupervisorOvertimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_overtime_submission_saves_supervisor_name_and_shows_in_admin_approval(): void
    {
        Storage::fake('public');
        Carbon::setTestNow(Carbon::parse('2026-12-18 18:30:00'));

        $policy = WorkPolicy::create([
            'name' => 'Standar',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'require_gps_radius' => false,
            'require_logbook' => true,
            'working_days' => [1, 2, 3, 4, 5],
        ]);
        $office = OfficeLocation::create([
            'name' => 'Kantor Pusat',
            'latitude' => -7.785,
            'longitude' => 110.447,
            'radius_meters' => 150,
            'is_active' => true,
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $worker = User::factory()->create([
            'role' => 'magang',
            'is_active' => true,
            'work_policy_id' => $policy->id,
            'office_location_id' => $office->id,
        ]);

        Attendance::create([
            'user_id' => $worker->id,
            'office_location_id' => $office->id,
            'date' => '2026-12-18',
            'check_in_at' => Carbon::parse('2026-12-18 07:55:00'),
            'check_in_status' => 'on_time',
            'approval_status' => 'approved',
        ]);

        Sanctum::actingAs($worker);

        $this->post('/api/attendances/check-out', [
            'latitude' => -7.785,
            'longitude' => 110.447,
            'logbook_note' => 'Menyelesaikan modul laporan',
            'photo' => UploadedFile::fake()->image('out.jpg', 400, 400),
            'is_overtime' => '1',
            'overtime_end_time' => '18:30',
            'overtime_supervisor_name' => 'Pak Hendra Wijaya',
            'overtime_reason' => 'Finalisasi deployment',
        ])->assertOk()
            ->assertJsonPath('attendance.overtime.supervisor_name', 'Pak Hendra Wijaya');

        $overtime = OvertimeRequest::where('user_id', $worker->id)->firstOrFail();
        $this->assertSame('Pak Hendra Wijaya', $overtime->supervisor_name);

        $this->actingAs($admin)
            ->get(route('admin.approvals.index', ['tab' => 'overtime', 'status' => 'pending']))
            ->assertOk()
            ->assertSee('Atasan: Pak Hendra Wijaya');

        Carbon::setTestNow();
    }
}

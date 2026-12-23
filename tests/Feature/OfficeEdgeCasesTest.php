<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\LeaveRequest;
use App\Models\OfficeLocation;
use App\Models\User;
use App\Models\WorkPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OfficeEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    public function test_approved_full_day_leave_blocks_checkin_while_half_day_allows_it(): void
    {
        Storage::fake('public');
        Carbon::setTestNow(Carbon::parse('2026-12-23 07:55:00'));

        $policy = WorkPolicy::create([
            'name' => 'Default',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'working_days' => [1, 2, 3, 4, 5],
            'require_gps_radius' => false,
            'require_logbook' => false,
        ]);
        $office = OfficeLocation::create([
            'name' => 'Kantor Pusat',
            'latitude' => -7.785,
            'longitude' => 110.447,
            'radius_meters' => 150,
            'is_active' => true,
        ]);

        $workerFull = User::factory()->create(['role' => 'magang', 'is_active' => true, 'work_policy_id' => $policy->id, 'office_location_id' => $office->id]);
        $workerHalf = User::factory()->create(['role' => 'magang', 'is_active' => true, 'work_policy_id' => $policy->id, 'office_location_id' => $office->id]);

        LeaveRequest::create([
            'user_id' => $workerFull->id,
            'type' => 'permit',
            'is_half_day' => false,
            'start_date' => '2026-12-23',
            'end_date' => '2026-12-23',
            'reason' => 'Acara keluarga',
            'status' => 'approved',
        ]);

        LeaveRequest::create([
            'user_id' => $workerHalf->id,
            'type' => 'permit',
            'is_half_day' => true,
            'start_date' => '2026-12-23',
            'end_date' => '2026-12-23',
            'start_time' => '13:00:00',
            'end_time' => '17:00:00',
            'reason' => 'Urusan kampus siang',
            'status' => 'approved',
        ]);

        Sanctum::actingAs($workerFull);
        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('is_on_leave_today', true)
            ->assertJsonPath('is_working_day_today', false);

        $this->post('/api/attendances/check-in', [
            'latitude' => -7.785,
            'longitude' => 110.447,
            'photo' => UploadedFile::fake()->image('in.jpg', 400, 400),
        ])->assertStatus(422);

        Sanctum::actingAs($workerHalf);
        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('is_on_leave_today', false)
            ->assertJsonPath('is_working_day_today', true);

        $this->post('/api/attendances/check-in', [
            'latitude' => -7.785,
            'longitude' => 110.447,
            'photo' => UploadedFile::fake()->image('in.jpg', 400, 400),
        ])->assertOk();

        Carbon::setTestNow();
    }

    public function test_overlapping_leave_is_rejected_and_correction_recalculates_lateness(): void
    {
        $policy = WorkPolicy::create([
            'name' => 'Default',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'working_days' => [1, 2, 3, 4, 5],
            'require_gps_radius' => false,
            'require_logbook' => false,
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $worker = User::factory()->create(['role' => 'magang', 'is_active' => true, 'work_policy_id' => $policy->id]);

        // Leave overlap check
        $this->actingAs($worker)
            ->post(route('worker.requests.leaves.store'), [
                'type' => 'permit',
                'is_half_day' => '0',
                'start_date' => '2026-12-10',
                'end_date' => '2026-12-12',
                'reason' => 'Urusan keluarga',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($worker)
            ->post(route('worker.requests.leaves.store'), [
                'type' => 'sick',
                'is_half_day' => '0',
                'start_date' => '2026-12-11',
                'end_date' => '2026-12-11',
                'reason' => 'Sakit',
            ])
            ->assertSessionHasErrors('start_date');

        // Correction time order check
        $this->actingAs($worker)
            ->post(route('worker.requests.corrections.store'), [
                'date' => '2026-12-14',
                'requested_check_in' => '17:00',
                'requested_check_out' => '08:00',
                'reason' => 'Terbalik',
            ])
            ->assertSessionHasErrors('requested_check_out');

        // Late attendance corrected to on-time 07:55 recalculates status & late_minutes
        $att = Attendance::create([
            'user_id' => $worker->id,
            'date' => '2026-12-14',
            'check_in_at' => '2026-12-14 08:30:00',
            'check_out_at' => '2026-12-14 17:00:00',
            'check_in_status' => 'late',
            'late_minutes' => 30,
            'approval_status' => 'approved',
            'work_duration_minutes' => 510,
        ]);

        $corr = AttendanceCorrection::create([
            'user_id' => $worker->id,
            'attendance_id' => $att->id,
            'date' => '2026-12-14',
            'requested_check_in_at' => '2026-12-14 07:55:00',
            'requested_check_out_at' => '2026-12-14 17:05:00',
            'reason' => 'Jam perangkat sempat meleset',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.approvals.corrections.review', $corr), ['decision' => 'approved'])
            ->assertSessionHasNoErrors();

        $att->refresh();
        $this->assertSame('on_time', $att->check_in_status);
        $this->assertSame(0, (int) $att->late_minutes);
        $this->assertSame(550, (int) $att->work_duration_minutes);

        // Duplicate correction for same date is rejected
        $this->actingAs($worker)
            ->post(route('worker.requests.corrections.store'), [
                'date' => '2026-12-14',
                'requested_check_in' => '07:50',
                'reason' => 'Dobel kirim',
            ])
            ->assertSessionHasErrors('date');
    }

    public function test_security_headers_are_present_on_responses(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(self), geolocation=(self), microphone=()');
    }

    public function test_morning_half_day_leave_adjusts_effective_checkin_start_time(): void
    {
        Storage::fake('public');

        $policy = WorkPolicy::create([
            'name' => 'Default',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'working_days' => [1, 2, 3, 4, 5],
            'require_gps_radius' => false,
            'require_logbook' => false,
        ]);
        $office = OfficeLocation::create([
            'name' => 'Kantor Pusat',
            'latitude' => -7.785,
            'longitude' => 110.447,
            'radius_meters' => 150,
            'is_active' => true,
        ]);

        $worker = User::factory()->create([
            'role' => 'magang',
            'is_active' => true,
            'work_policy_id' => $policy->id,
            'office_location_id' => $office->id,
        ]);

        LeaveRequest::create([
            'user_id' => $worker->id,
            'type' => 'permit',
            'is_half_day' => true,
            'start_date' => '2026-12-23',
            'end_date' => '2026-12-23',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'reason' => 'Urusan kampus pagi',
            'status' => 'approved',
        ]);

        // Check-in at 12:15 => 15 minutes late from 12:00 (NOT 255 minutes from 08:00)
        Carbon::setTestNow(Carbon::parse('2026-12-23 12:15:00'));
        Sanctum::actingAs($worker);

        $this->post('/api/attendances/check-in', [
            'latitude' => -7.785,
            'longitude' => 110.447,
            'photo' => UploadedFile::fake()->image('in.jpg', 400, 400),
        ])->assertOk()
            ->assertJsonPath('attendance.check_in_status', 'late')
            ->assertJsonPath('attendance.late_minutes', 15);

        // Also test delayed approval: worker checked in at 12:00 while half-day leave was still pending,
        // then admin approves the half-day leave later => attendance recalculates to on_time (0m)!
        $worker2 = User::factory()->create([
            'role' => 'magang',
            'is_active' => true,
            'work_policy_id' => $policy->id,
            'office_location_id' => $office->id,
        ]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $pendingLeave = LeaveRequest::create([
            'user_id' => $worker2->id,
            'type' => 'permit',
            'is_half_day' => true,
            'start_date' => '2026-12-23',
            'end_date' => '2026-12-23',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'reason' => 'Izin pagi',
            'status' => 'pending',
        ]);

        $lateAtt = Attendance::create([
            'user_id' => $worker2->id,
            'date' => '2026-12-23',
            'check_in_at' => '2026-12-23 12:00:00',
            'check_in_status' => 'late',
            'late_minutes' => 240,
            'approval_status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.approvals.leaves.review', $pendingLeave), ['decision' => 'approved'])
            ->assertSessionHasNoErrors();

        $lateAtt->refresh();
        $this->assertSame('on_time', $lateAtt->check_in_status);
        $this->assertSame(0, (int) $lateAtt->late_minutes);

        Carbon::setTestNow();
    }
}

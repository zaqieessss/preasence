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

    public function test_worker_overtime_requires_checkout_tracks_actual_duration_3_day_proof_and_admin_time_edit(): void
    {
        Storage::fake('public');
        Carbon::setTestNow(Carbon::parse('2026-12-23 09:00:00'));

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

        $attendance = Attendance::create([
            'user_id' => $worker->id,
            'office_location_id' => $office->id,
            'date' => '2026-12-23',
            'check_in_at' => Carbon::parse('2026-12-23 07:55:00'),
            'check_in_status' => 'on_time',
            'approval_status' => 'approved',
        ]);

        // 1. Worker submits planned overtime in the morning (without WA proof yet)
        $this->actingAs($worker)
            ->post(route('worker.requests.overtimes.store'), [
                'date' => '2026-12-23',
                'supervisor_name' => 'Bu Sari',
                'reason' => 'Deploy fitur baru',
                'end_time' => '20:00',
            ])
            ->assertRedirect();

        $ot = OvertimeRequest::where('user_id', $worker->id)->firstOrFail();
        $this->assertNull($ot->check_in_at);
        $this->assertNotNull($ot->proof_deadline_at);

        // 2. Cannot start overtime before regular check-out
        $this->actingAs($worker)
            ->post(route('worker.overtimes.start'), [
                'overtime_request_id' => $ot->id,
                'latitude' => -7.785,
                'longitude' => 110.447,
                'photo' => UploadedFile::fake()->image('ot-in.jpg', 400, 400),
            ])
            ->assertSessionHasErrors('overtime');

        // 3. Regular check-out completed at 17:00
        $attendance->update([
            'check_out_at' => Carbon::parse('2026-12-23 17:00:00'),
            'work_duration_minutes' => 540,
        ]);

        // 4. Start overtime with Foto + GPS at 17:10
        Carbon::setTestNow(Carbon::parse('2026-12-23 17:10:00'));
        $this->actingAs($worker)
            ->post(route('worker.overtimes.start'), [
                'overtime_request_id' => $ot->id,
                'latitude' => -7.785,
                'longitude' => 110.447,
                'photo' => UploadedFile::fake()->image('ot-in.jpg', 400, 400),
            ])
            ->assertSessionHasNoErrors();

        $ot->refresh();
        $this->assertSame('17:10', $ot->check_in_at->format('H:i'));

        // 5. Finish overtime with Foto + GPS at 19:25 -> actual 135 mins (2j 15m), still pending (not in report)
        Carbon::setTestNow(Carbon::parse('2026-12-23 19:25:00'));
        $this->actingAs($worker)
            ->post(route('worker.overtimes.finish', $ot), [
                'latitude' => -7.785,
                'longitude' => 110.447,
                'photo' => UploadedFile::fake()->image('ot-out.jpg', 400, 400),
            ])
            ->assertSessionHasNoErrors();

        $ot->refresh();
        $this->assertSame(135, (int) $ot->overtime_minutes);
        $this->assertSame('pending', $ot->status);

        // Admin cannot approve before WA proof is uploaded
        $this->actingAs($admin)
            ->post(route('admin.approvals.overtime.review', $ot), ['decision' => 'approved'])
            ->assertSessionHasErrors('approval');

        // 6. Upload WA proof within 3 days (day +2)
        Carbon::setTestNow(Carbon::parse('2026-12-25 10:00:00'));
        $this->actingAs($worker)
            ->post(route('worker.requests.overtimes.proof', $ot), [
                'proof_attachment' => UploadedFile::fake()->image('wa-proof.jpg', 400, 400),
            ])
            ->assertSessionHasNoErrors();

        $ot->refresh();
        $this->assertNotNull($ot->proof_attachment);

        // Admin can approve once WA proof is uploaded
        $this->actingAs($admin)
            ->post(route('admin.approvals.overtime.review', $ot), ['decision' => 'approved'])
            ->assertSessionHasNoErrors();
        $this->assertSame('approved', $ot->fresh()->status);

        // 7. Admin edits ONLY end time to 19:40 -> overtime_minutes = 150, end_time_edited_at set, start_time_edited_at null
        $this->actingAs($admin)
            ->patch(route('admin.overtimes.update-times', $ot), [
                'edit_field' => 'out',
                'check_out_time' => '19:40',
            ])
            ->assertSessionHasNoErrors();

        $ot->refresh();
        $this->assertSame(150, (int) $ot->overtime_minutes);
        $this->assertNull($ot->start_time_edited_at);
        $this->assertNotNull($ot->end_time_edited_at);

        Carbon::setTestNow();
    }
}

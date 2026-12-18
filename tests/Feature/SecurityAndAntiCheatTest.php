<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAndAntiCheatTest extends TestCase
{
    use RefreshDatabase;

    private function validPngBase64(): string
    {
        return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
    }

    public function test_role_isolation_and_inactive_user_cannot_access_or_checkin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $worker = User::where('email', 'pkl@edrea.co.id')->firstOrFail();
        $admin = User::where('email', 'admin@edrea.co.id')->firstOrFail();

        // Worker cannot access admin routes
        $this->actingAs($worker)->get(route('admin.dashboard'))->assertRedirect(route('worker.dashboard'));
        $this->actingAs($worker)->get(route('admin.reports.index'))->assertRedirect(route('worker.dashboard'));
        $this->actingAs($worker)->post(route('admin.approvals.bulk'), [
            'tab' => 'checkins',
            'decision' => 'approved',
            'ids' => [1],
        ])->assertRedirect(route('worker.dashboard'));

        // Admin cannot access worker routes
        $this->actingAs($admin)->get(route('worker.dashboard'))->assertRedirect(route('admin.dashboard'));

        // Deactivated user is logged out and blocked
        $worker->update(['is_active' => false]);
        $this->actingAs($worker)->get(route('worker.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_malicious_or_fake_photo_data_is_rejected(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $worker = User::where('email', 'pkl@edrea.co.id')->firstOrFail();
        Attendance::where('user_id', $worker->id)->delete();

        $this->travelTo(Carbon::today()->setTime(7, 50));

        // Attempt 1: PHP file disguised as data:image/php
        $phpPayload = 'data:image/php;base64,'.base64_encode('<?php echo "pwned"; ?>');
        $this->actingAs($worker)
            ->post(route('worker.attendances.check-in'), [
                'latitude' => -6.2000100,
                'longitude' => 106.8166700,
                'photo_data' => $phpPayload,
            ])
            ->assertSessionHasErrors('photo');

        // Attempt 2: Non-image bytes disguised as data:image/png
        $fakePng = 'data:image/png;base64,'.base64_encode('not-a-real-png-binary');
        $this->actingAs($worker)
            ->post(route('worker.attendances.check-in'), [
                'latitude' => -6.2000100,
                'longitude' => 106.8166700,
                'photo_data' => $fakePng,
            ])
            ->assertSessionHasErrors('photo');

        $this->assertSame(0, Attendance::where('user_id', $worker->id)->count());
    }

    public function test_cannot_claim_overtime_before_17_00_or_future_overtime_past_checkout_time(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $magang = User::where('email', 'magang@edrea.co.id')->firstOrFail();

        // Attempt 1: Checking out at 14:00 (before 17:00) and claiming overtime
        $this->travelTo(Carbon::today()->setTime(14, 0));
        $this->actingAs($magang)
            ->post(route('worker.attendances.check-out'), [
                'latitude' => -6.2000100,
                'longitude' => 106.8166700,
                'logbook_note' => 'Pulang siang.',
                'photo_data' => $this->validPngBase64(),
                'is_overtime' => '1',
                'overtime_end_time' => '19:00',
                'overtime_reason' => 'Klaim lembur palsu sebelum jam pulang',
            ])
            ->assertSessionHasErrors('overtime_end_time');

        // Attempt 2: Checking out at 17:15 and claiming overtime until 22:00 (future time!)
        $this->travelTo(Carbon::today()->setTime(17, 15));
        $this->actingAs($magang)
            ->post(route('worker.attendances.check-out'), [
                'latitude' => -6.2000100,
                'longitude' => 106.8166700,
                'logbook_note' => 'Pulang 17:15.',
                'photo_data' => $this->validPngBase64(),
                'is_overtime' => '1',
                'overtime_end_time' => '22:00',
                'overtime_reason' => 'Klaim lembur 5 jam padahal pulang 17:15',
            ])
            ->assertSessionHasErrors('overtime_end_time');

        $this->assertSame(0, OvertimeRequest::where('user_id', $magang->id)->count());
    }

    public function test_duplicate_checkin_and_checkout_without_checkin_are_blocked(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $worker = User::where('email', 'pkl@edrea.co.id')->firstOrFail();

        // Duplicate check-in on same day (when status is pending/approved) is blocked
        $this->travelTo(Carbon::today()->setTime(7, 55));
        $this->actingAs($worker)
            ->post(route('worker.attendances.check-in'), [
                'latitude' => -6.2000100,
                'longitude' => 106.8166700,
                'photo_data' => $this->validPngBase64(),
            ])
            ->assertSessionHasErrors('attendance');

        // Check-out without check-in is blocked
        Attendance::where('user_id', $worker->id)->delete();
        $this->actingAs($worker)
            ->post(route('worker.attendances.check-out'), [
                'latitude' => -6.2000100,
                'longitude' => 106.8166700,
                'logbook_note' => 'Test',
                'photo_data' => $this->validPngBase64(),
            ])
            ->assertSessionHasErrors('attendance');
    }

    public function test_approved_leave_and_overtime_cannot_be_re_reviewed(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@edrea.co.id')->firstOrFail();
        $magang = User::where('email', 'magang@edrea.co.id')->firstOrFail();

        $leave = LeaveRequest::create([
            'user_id' => $magang->id,
            'type' => 'permit',
            'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(),
            'reason' => 'Urusan keluarga.',
            'status' => 'approved',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.approvals.leaves.review', $leave), ['decision' => 'rejected'])
            ->assertSessionHasErrors('approval');
        $this->assertSame('approved', $leave->fresh()->status);

        $ot = OvertimeRequest::create([
            'user_id' => $magang->id,
            'date' => now()->toDateString(),
            'start_time' => '17:00:00',
            'end_time' => '19:00:00',
            'overtime_minutes' => 120,
            'reason' => 'Lembur proyek.',
            'status' => 'approved',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.approvals.overtime.review', $ot), ['decision' => 'rejected'])
            ->assertSessionHasErrors('approval');
        $this->assertSame('approved', $ot->fresh()->status);
    }
}

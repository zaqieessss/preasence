<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PruneOldAttendancePhotosTest extends TestCase
{
    use RefreshDatabase;

    public function test_prunes_photos_older_than_one_year_while_keeping_attendance_records(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['role' => 'magang']);

        $oldIn = 'attendance-photos/old-in.jpg';
        $oldOut = 'attendance-photos/old-out.jpg';
        $recentIn = 'attendance-photos/recent-in.jpg';

        Storage::disk('public')->put($oldIn, 'old-in-bytes');
        Storage::disk('public')->put($oldOut, 'old-out-bytes');
        Storage::disk('public')->put($recentIn, 'recent-in-bytes');

        $oldAttendance = Attendance::create([
            'user_id' => $user->id,
            'date' => now()->subDays(400)->toDateString(),
            'check_in_status' => 'on_time',
            'work_duration_minutes' => 480,
            'check_in_photo' => $oldIn,
            'check_out_photo' => $oldOut,
        ]);

        $recentAttendance = Attendance::create([
            'user_id' => $user->id,
            'date' => now()->subDays(30)->toDateString(),
            'check_in_status' => 'on_time',
            'work_duration_minutes' => 480,
            'check_in_photo' => $recentIn,
        ]);

        $this->artisan('attendance:prune-photos', ['--days' => 365])
            ->assertExitCode(0);

        Storage::disk('public')->assertMissing($oldIn);
        Storage::disk('public')->assertMissing($oldOut);
        Storage::disk('public')->assertExists($recentIn);

        $oldAttendance->refresh();
        $recentAttendance->refresh();

        $this->assertNull($oldAttendance->check_in_photo);
        $this->assertNull($oldAttendance->check_out_photo);
        $this->assertSame(480, $oldAttendance->work_duration_minutes);
        $this->assertSame($recentIn, $recentAttendance->check_in_photo);
    }

    public function test_dry_run_does_not_delete_photos_or_update_records(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['role' => 'pkl']);
        $oldIn = 'attendance-photos/dry-in.jpg';
        Storage::disk('public')->put($oldIn, 'bytes');

        $oldAttendance = Attendance::create([
            'user_id' => $user->id,
            'date' => now()->subDays(400)->toDateString(),
            'check_in_status' => 'on_time',
            'check_in_photo' => $oldIn,
        ]);

        $this->artisan('attendance:prune-photos', ['--days' => 365, '--dry-run' => true])
            ->assertExitCode(0);

        Storage::disk('public')->assertExists($oldIn);
        $this->assertSame($oldIn, $oldAttendance->fresh()->check_in_photo);
    }
}

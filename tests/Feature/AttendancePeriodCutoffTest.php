<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use App\Models\WorkPolicy;
use App\Services\AttendancePeriodService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendancePeriodCutoffTest extends TestCase
{
    use RefreshDatabase;

    public function test_period_service_resolves_26_to_25_cycle_and_default_period(): void
    {
        $beforeCutoff = AttendancePeriodService::defaultPeriod(Carbon::create(2026, 12, 25));
        $this->assertSame(['month' => 12, 'year' => 2026], $beforeCutoff);

        $afterCutoff = AttendancePeriodService::defaultPeriod(Carbon::create(2026, 12, 26));
        $this->assertSame(['month' => 1, 'year' => 2027], $afterCutoff);

        $decRange = AttendancePeriodService::range(12, 2026);
        $this->assertSame('2026-11-26', $decRange['start']->toDateString());
        $this->assertSame('2026-12-25', $decRange['end']->toDateString());

        $janRange = AttendancePeriodService::range(1, 2027);
        $this->assertSame('2026-12-26', $janRange['start']->toDateString());
        $this->assertSame('2027-01-25', $janRange['end']->toDateString());
    }

    public function test_admin_report_uses_26_to_25_monthly_cutoff(): void
    {
        $policy = WorkPolicy::create([
            'name' => 'Default',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'grace_minutes' => 15,
            'weekly_grace_quota' => 2,
            'working_days' => [1, 2, 3, 4, 5],
            'require_gps_radius' => false,
            'require_logbook' => false,
        ]);

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $worker = User::factory()->create([
            'name' => 'Peserta Cutoff',
            'role' => 'magang',
            'is_active' => true,
            'work_policy_id' => $policy->id,
        ]);

        // Masuk ke periode Desember 2026 (26 Nov - 25 Des 2026)
        Attendance::create([
            'user_id' => $worker->id,
            'date' => '2026-11-26',
            'check_in_at' => '2026-11-26 07:55:00',
            'check_out_at' => '2026-11-26 17:00:00',
            'check_in_status' => 'on_time',
            'approval_status' => 'approved',
            'work_duration_minutes' => 540,
        ]);

        // Masuk ke periode Januari 2027 (26 Des 2026 - 25 Jan 2027)
        Attendance::create([
            'user_id' => $worker->id,
            'date' => '2026-12-26',
            'check_in_at' => '2026-12-26 07:55:00',
            'check_out_at' => '2026-12-26 17:00:00',
            'check_in_status' => 'on_time',
            'approval_status' => 'approved',
            'work_duration_minutes' => 540,
        ]);

        $decResponse = $this->actingAs($admin)
            ->get(route('admin.reports.show', ['user' => $worker->id, 'month' => 12, 'year' => 2026]));

        $decResponse->assertOk();
        $decResponse->assertSee('26 Nov 2026');
        $decResponse->assertDontSee('26 Des 2026');

        $janResponse = $this->actingAs($admin)
            ->get(route('admin.reports.show', ['user' => $worker->id, 'month' => 1, 'year' => 2027]));

        $janResponse->assertOk();
        $janResponse->assertSee('26 Des 2026');
        $janResponse->assertDontSee('26 Nov 2026');

        // Custom range: 2026-11-25 s/d 2026-12-27 mencakup kedua tanggal tersebut
        $customPrint = $this->actingAs($admin)
            ->get(route('admin.reports.print', ['start_date' => '2026-11-25', 'end_date' => '2026-12-27']));

        $customPrint->assertOk();
        $customPrint->assertSee('25 Nov 2026');
        $customPrint->assertSee('27 Des 2026');
        $customPrint->assertSee('Peserta Cutoff');
    }
}

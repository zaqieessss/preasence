<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkerPortalTest extends TestCase
{
    use RefreshDatabase;

    private function sampleBase64Image(): string
    {
        return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';
    }

    public function test_worker_login_redirects_to_worker_dashboard_and_blocks_admin_routes(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post('/login', [
            'email' => 'pkl@edrea.co.id',
            'password' => 'password123',
        ])->assertRedirect('/app/dashboard');

        $this->get('/admin/dashboard')->assertRedirect('/app/dashboard');
    }

    public function test_all_worker_roles_can_access_worker_pages(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['pkl@edrea.co.id', 'magang@edrea.co.id', 'freelancer@edrea.co.id'] as $email) {
            $user = User::where('email', $email)->firstOrFail();

            $this->actingAs($user)->get('/app/dashboard')->assertOk();
            $this->actingAs($user)->get('/app/attendances')->assertOk();
            $this->actingAs($user)->get('/app/requests')->assertOk();
            $this->actingAs($user)->get('/app/profile')->assertOk();
        }
    }

    public function test_worker_checkin_and_checkout_require_live_camera_and_office_gps_radius(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $user = User::where('email', 'pkl@edrea.co.id')->firstOrFail();
        Attendance::where('user_id', $user->id)->delete();

        $this->travelTo(Carbon::today()->setTime(7, 55));

        // Outside radius (>100m away)
        $this->actingAs($user)
            ->post(route('worker.attendances.check-in'), [
                'latitude' => -6.2100000,
                'longitude' => 106.8166667,
                'photo_data' => $this->sampleBase64Image(),
            ])
            ->assertSessionHasErrors('location');

        // Inside radius with live camera
        $this->actingAs($user)
            ->post(route('worker.attendances.check-in'), [
                'latitude' => -6.2000100,
                'longitude' => 106.8166700,
                'photo_data' => $this->sampleBase64Image(),
            ])
            ->assertSessionHasNoErrors();

        $att = Attendance::where('user_id', $user->id)->whereDate('date', Carbon::today())->firstOrFail();
        $this->assertSame('on_time', $att->check_in_status);
        $this->assertNotNull($att->check_in_photo);

        // Check-out without camera photo is rejected
        $this->travelTo(Carbon::today()->setTime(17, 5));

        $this->actingAs($user)
            ->post(route('worker.attendances.check-out'), [
                'latitude' => -6.2000100,
                'longitude' => 106.8166700,
                'logbook_note' => 'Menyelesaikan modul presensi pekerja.',
            ])
            ->assertSessionHasErrors('photo_data');

        // Check-out outside radius is rejected
        $this->actingAs($user)
            ->post(route('worker.attendances.check-out'), [
                'latitude' => -6.2100000,
                'longitude' => 106.8166700,
                'logbook_note' => 'Menyelesaikan modul presensi pekerja.',
                'photo_data' => $this->sampleBase64Image(),
            ])
            ->assertSessionHasErrors('location');

        // Check-out inside radius with live camera succeeds
        $this->actingAs($user)
            ->post(route('worker.attendances.check-out'), [
                'latitude' => -6.2000100,
                'longitude' => 106.8166700,
                'logbook_note' => 'Menyelesaikan modul presensi pekerja.',
                'photo_data' => $this->sampleBase64Image(),
            ])
            ->assertSessionHasNoErrors();

        $att->refresh();
        $this->assertNotNull($att->check_out_at);
        $this->assertNotNull($att->check_out_photo);
        $this->assertSame('Menyelesaikan modul presensi pekerja.', $att->logbook_note);
        $this->assertSame(540, $att->work_duration_minutes);
    }

    public function test_checkin_after_start_time_is_marked_late_without_grace_tolerance(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $user = User::where('email', 'magang@edrea.co.id')->firstOrFail();
        Attendance::where('user_id', $user->id)->delete();

        $monday = Carbon::today()->startOfWeek(Carbon::MONDAY)->setTime(8, 5);
        $this->travelTo($monday);

        $this->actingAs($user)
            ->post(route('worker.attendances.check-in'), [
                'latitude' => -6.2000100,
                'longitude' => 106.8166700,
                'photo_data' => $this->sampleBase64Image(),
            ])
            ->assertSessionHasNoErrors();

        $att = Attendance::where('user_id', $user->id)
            ->whereDate('date', $monday->toDateString())
            ->firstOrFail();

        $this->assertSame('late', $att->check_in_status);
        $this->assertSame(5, $att->late_minutes);
        $this->assertFalse($att->used_grace_tolerance);
    }

    public function test_worker_can_submit_leave_and_correction_requests(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::where('email', 'freelancer@edrea.co.id')->firstOrFail();

        $this->actingAs($user)
            ->post(route('worker.requests.leaves.store'), [
                'type' => 'permit',
                'start_date' => now()->addDay()->toDateString(),
                'end_date' => now()->addDay()->toDateString(),
                'reason' => 'Urusan keluarga mendadak.',
            ])
            ->assertRedirect(route('worker.requests.index', ['tab' => 'leaves']));

        $this->assertSame(1, LeaveRequest::where('user_id', $user->id)->count());

        $this->actingAs($user)
            ->post(route('worker.requests.corrections.store'), [
                'date' => now()->toDateString(),
                'requested_check_out' => '17:00',
                'reason' => 'Lupa klik check-out saat pulang.',
            ])
            ->assertRedirect(route('worker.requests.index', ['tab' => 'corrections']));

        $this->assertSame(1, AttendanceCorrection::where('user_id', $user->id)->count());
    }

    public function test_rejected_checkin_is_locked_for_admin_and_worker_can_resubmit(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('role', 'admin')->firstOrFail();
        $worker = User::where('email', 'pkl@edrea.co.id')->firstOrFail();
        Attendance::where('user_id', $worker->id)->delete();

        $this->travelTo(Carbon::today()->setTime(7, 50));

        // 1. Worker submits initial check-in
        $this->actingAs($worker)
            ->post(route('worker.attendances.check-in'), [
                'latitude' => -6.2000100,
                'longitude' => 106.8166700,
                'photo_data' => $this->sampleBase64Image(),
            ])
            ->assertSessionHasNoErrors();

        $attendance = Attendance::where('user_id', $worker->id)->whereDate('date', Carbon::today())->firstOrFail();
        $firstPhoto = $attendance->check_in_photo;

        // 2. Admin rejects check-in
        $this->actingAs($admin)
            ->post(route('admin.approvals.checkins.review', $attendance), [
                'decision' => 'rejected',
                'approval_note' => 'Foto buram, silakan foto ulang.',
            ])
            ->assertSessionHasNoErrors();

        $attendance->refresh();
        $this->assertSame('rejected', $attendance->approval_status);

        // 3. Admin cannot re-approve or change decision once rejected (and view shows locked state)
        $this->actingAs($admin)
            ->post(route('admin.approvals.checkins.review', $attendance), [
                'decision' => 'approved',
            ])
            ->assertSessionHasErrors('approval');

        $attendance->refresh();
        $this->assertSame('rejected', $attendance->approval_status);

        $this->actingAs($admin)
            ->get(route('admin.attendances.show', $attendance))
            ->assertOk()
            ->assertSee('Check-in Ditolak')
            ->assertDontSee('Approve Check-in');

        // 4. Worker sees re-check-in prompt and can resubmit
        $this->actingAs($worker)
            ->get(route('worker.dashboard'))
            ->assertOk()
            ->assertSee('Check-in Sebelumnya Ditolak Admin')
            ->assertSee('Foto buram, silakan foto ulang.');

        $this->travelTo(Carbon::today()->setTime(7, 55));

        $this->actingAs($worker)
            ->post(route('worker.attendances.check-in'), [
                'latitude' => -6.2000200,
                'longitude' => 106.8166800,
                'photo_data' => $this->sampleBase64Image(),
            ])
            ->assertSessionHasNoErrors();

        $attendance->refresh();
        $this->assertSame('pending', $attendance->approval_status);
        $this->assertNull($attendance->approved_by);
        $this->assertNull($attendance->approved_at);
        $this->assertNull($attendance->approval_note);
        $this->assertNotSame($firstPhoto, $attendance->check_in_photo);
    }

    public function test_weekend_and_indonesian_national_holidays_do_not_require_checkin(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $worker = User::where('email', 'pkl@edrea.co.id')->firstOrFail();
        Attendance::where('user_id', $worker->id)->delete();

        // Saturday (weekend)
        $saturday = Carbon::parse('2026-12-19 08:00:00');
        $this->travelTo($saturday);

        $this->actingAs($worker)
            ->get(route('worker.dashboard'))
            ->assertOk()
            ->assertSee('Akhir Pekan (Sabtu / Minggu)')
            ->assertSee('tidak wajib melakukan check-in');

        $this->actingAs($worker)
            ->post(route('worker.attendances.check-in'), [
                'latitude' => -6.2000100,
                'longitude' => 106.8166700,
                'photo_data' => $this->sampleBase64Image(),
            ])
            ->assertSessionHasErrors('attendance');

        // Indonesian National Holiday (Christmas 25 Dec 2026 - Friday)
        $christmas = Carbon::parse('2026-12-25 08:00:00');
        $this->travelTo($christmas);

        $this->actingAs($worker)
            ->get(route('worker.dashboard'))
            ->assertOk()
            ->assertSee('Hari Libur Nasional')
            ->assertSee('Kelahiran Yesus Kristus (Hari Raya Natal)');

        $this->actingAs($worker)
            ->post(route('worker.attendances.check-in'), [
                'latitude' => -6.2000100,
                'longitude' => 106.8166700,
                'photo_data' => $this->sampleBase64Image(),
            ])
            ->assertSessionHasErrors('attendance');
    }

    public function test_admin_calendar_can_add_workday_override_on_weekend_and_worker_can_checkin(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('role', 'admin')->firstOrFail();
        $worker = User::where('email', 'pkl@edrea.co.id')->firstOrFail();
        Attendance::where('user_id', $worker->id)->delete();

        $saturdayDate = '2026-12-19';

        // Admin views calendar & adds a workday adjustment on Saturday
        $this->actingAs($admin)
            ->get(route('admin.calendar.index', ['month' => 12, 'year' => 2026]))
            ->assertOk()
            ->assertSee('Kalender Kerja');

        $this->actingAs($admin)
            ->post(route('admin.calendar.store'), [
                'date' => $saturdayDate,
                'type' => 'workday',
                'name' => 'Masuk Penyesuaian Akhir Tahun',
                'description' => 'Wajib masuk untuk finalisasi proyek',
            ])
            ->assertSessionHasNoErrors();

        // Admin can also toggle an existing weekday between holiday -> workday -> deleted without unique violation
        $weekdayDate = '2026-12-16';
        $this->actingAs($admin)
            ->post(route('admin.calendar.store'), [
                'date' => $weekdayDate,
                'type' => 'holiday',
                'name' => 'Libur Khusus',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->post(route('admin.calendar.store'), [
                'date' => $weekdayDate,
                'type' => 'workday',
                'name' => 'Kembali Hari Kerja',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('workday', \App\Models\Holiday::whereDate('date', $weekdayDate)->firstOrFail()->type);

        // Worker can now check-in on that adjusted Saturday
        $this->travelTo(Carbon::parse($saturdayDate.' 07:55:00'));

        $this->actingAs($worker)
            ->post(route('worker.attendances.check-in'), [
                'latitude' => -6.2000100,
                'longitude' => 106.8166700,
                'photo_data' => $this->sampleBase64Image(),
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(
            Attendance::where('user_id', $worker->id)
                ->whereDate('date', $saturdayDate)
                ->where('check_in_status', 'on_time')
                ->exists()
        );
    }

    public function test_worker_can_checkout_without_logbook_when_policy_disables_require_logbook(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $worker = User::where('email', 'pkl@edrea.co.id')->firstOrFail();
        $worker->workPolicy->update(['require_logbook' => false]);

        $this->actingAs($worker)
            ->get(route('worker.dashboard'))
            ->assertOk()
            ->assertSee('(Opsional)');

        $this->actingAs($worker)
            ->post(route('worker.attendances.check-out'), [
                'latitude' => -6.2000100,
                'longitude' => 106.8166700,
                'logbook_note' => '',
                'photo_data' => $this->sampleBase64Image(),
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_magang_can_submit_overtime_at_checkout_up_to_22_00_and_pkl_cannot(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $magang = User::where('email', 'magang@edrea.co.id')->firstOrFail();
        $pkl = User::where('email', 'pkl@edrea.co.id')->firstOrFail();

        $this->travelTo(Carbon::today()->setTime(19, 30));

        // Overtime past 22:00 is rejected
        $this->actingAs($magang)
            ->post(route('worker.attendances.check-out'), [
                'latitude' => -6.2000100,
                'longitude' => 106.8166700,
                'logbook_note' => 'Finalisasi rilis.',
                'photo_data' => $this->sampleBase64Image(),
                'is_overtime' => '1',
                'overtime_end_time' => '22:30',
                'overtime_reason' => 'Testing batas 22:00',
            ])
            ->assertSessionHasErrors('overtime_end_time');

        // Magang Hub checks out once with overtime until 19:30 (2 jam 30 menit)
        $this->actingAs($magang)
            ->post(route('worker.attendances.check-out'), [
                'latitude' => -6.2000100,
                'longitude' => 106.8166700,
                'logbook_note' => 'Finalisasi rilis.',
                'photo_data' => $this->sampleBase64Image(),
                'is_overtime' => '1',
                'overtime_end_time' => '19:30',
                'overtime_reason' => 'Menyelesaikan deploy modul presensi.',
            ])
            ->assertSessionHasNoErrors();

        $ot = \App\Models\OvertimeRequest::where('user_id', $magang->id)->firstOrFail();
        $this->assertSame(150, $ot->overtime_minutes);
        $this->assertSame('pending', $ot->status);
        $this->assertNotNull($ot->check_out_photo);

        // PKL cannot submit overtime
        $this->actingAs($pkl)
            ->post(route('worker.attendances.check-out'), [
                'latitude' => -6.2000100,
                'longitude' => 106.8166700,
                'logbook_note' => 'Pekerjaan PKL.',
                'photo_data' => $this->sampleBase64Image(),
                'is_overtime' => '1',
                'overtime_end_time' => '19:00',
                'overtime_reason' => 'Coba lembur PKL',
            ])
            ->assertSessionHasErrors('overtime');
    }

    public function test_worker_can_submit_half_day_leave_and_upload_sick_note_later(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $worker = User::where('email', 'freelancer@edrea.co.id')->firstOrFail();
        $otherWorker = User::where('email', 'pkl@edrea.co.id')->firstOrFail();

        // 1. Half-day leave rejects end_time <= start_time
        $this->actingAs($worker)
            ->post(route('worker.requests.leaves.store'), [
                'type' => 'permit',
                'is_half_day' => '1',
                'start_date' => now()->addDay()->toDateString(),
                'start_time' => '13:00',
                'end_time' => '11:00',
                'reason' => 'Izin setengah hari pagi.',
            ])
            ->assertSessionHasErrors('end_time');

        // 2. Valid half-day leave stores start_time, end_time, and syncs end_date = start_date
        $leaveDate = now()->addDays(2)->toDateString();
        $this->actingAs($worker)
            ->post(route('worker.requests.leaves.store'), [
                'type' => 'permit',
                'is_half_day' => '1',
                'start_date' => $leaveDate,
                'end_date' => now()->addDays(5)->toDateString(),
                'start_time' => '08:00',
                'end_time' => '12:00',
                'reason' => 'Mengurus perpanjangan SIM.',
            ])
            ->assertRedirect(route('worker.requests.index', ['tab' => 'leaves']));

        $halfDayLeave = LeaveRequest::where('user_id', $worker->id)->latest('id')->firstOrFail();
        $this->assertTrue($halfDayLeave->is_half_day);
        $this->assertSame($leaveDate, $halfDayLeave->start_date->toDateString());
        $this->assertSame($leaveDate, $halfDayLeave->end_date->toDateString());
        $this->assertSame('08:00 – 12:00 WIB', $halfDayLeave->formattedTimeRange());

        // 3. Sick leave without attachment initially, then upload doctor's note later
        $this->actingAs($worker)
            ->post(route('worker.requests.leaves.store'), [
                'type' => 'sick',
                'is_half_day' => '0',
                'start_date' => now()->toDateString(),
                'end_date' => now()->toDateString(),
                'reason' => 'Demam tinggi, surat dokter menyusul siang hari.',
            ])
            ->assertRedirect(route('worker.requests.index', ['tab' => 'leaves']));

        $sickLeave = LeaveRequest::where('user_id', $worker->id)->where('type', 'sick')->latest('id')->firstOrFail();
        $this->assertNull($sickLeave->attachment_path);

        // Another worker cannot upload attachment to someone else's leave
        $this->actingAs($otherWorker)
            ->post(route('worker.requests.leaves.attachment', $sickLeave), [
                'attachment' => \Illuminate\Http\UploadedFile::fake()->image('surat-palsu.jpg'),
            ])
            ->assertForbidden();

        // Owner uploads doctor's note later
        $this->actingAs($worker)
            ->post(route('worker.requests.leaves.attachment', $sickLeave), [
                'attachment' => \Illuminate\Http\UploadedFile::fake()->image('surat-dokter.jpg'),
            ])
            ->assertRedirect(route('worker.requests.index', ['tab' => 'leaves']));

        $sickLeave->refresh();
        $this->assertNotNull($sickLeave->attachment_path);
        Storage::disk('public')->assertExists($sickLeave->attachment_path);
    }
}

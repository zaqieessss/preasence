<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use App\Models\WorkPolicy;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    public function test_non_admin_user_cannot_access_admin_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);

        $pklUser = User::where('email', 'pkl@edrea.co.id')->firstOrFail();

        $this->actingAs($pklUser)
            ->get('/admin/dashboard')
            ->assertRedirect('/app/dashboard');
    }

    public function test_admin_can_access_all_seven_sidebar_pages(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@edrea.co.id')->firstOrFail();

        $routes = [
            '/admin/dashboard',
            '/admin/attendances',
            '/admin/approvals',
            '/admin/approvals?tab=checkins',
            '/admin/approvals?tab=leaves',
            '/admin/approvals?tab=corrections',
            '/admin/users',
            '/admin/reports',
            '/admin/settings',
        ];

        foreach ($routes as $uri) {
            $this->actingAs($admin)
                ->get($uri)
                ->assertOk();
        }
    }

    public function test_admin_can_login_via_login_page(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post('/login', [
            'email' => 'admin@edrea.co.id',
            'password' => 'password123',
        ])->assertRedirect('/admin/dashboard');

        $this->assertAuthenticated();
    }

    public function test_all_participant_roles_share_same_wfo_policy(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, WorkPolicy::count());

        $pkl = User::where('email', 'pkl@edrea.co.id')->firstOrFail();
        $magang = User::where('email', 'magang@edrea.co.id')->firstOrFail();
        $freelancer = User::where('email', 'freelancer@edrea.co.id')->firstOrFail();

        $this->assertSame($pkl->work_policy_id, $magang->work_policy_id);
        $this->assertSame($pkl->work_policy_id, $freelancer->work_policy_id);
        $this->assertSame('wfo', $pkl->workPolicy->work_mode);
    }

    public function test_admin_can_approve_checkin_in_approval_center(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@edrea.co.id')->firstOrFail();
        $checkin = Attendance::where('approval_status', 'pending')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.approvals.checkins.review', $checkin), [
                'decision' => 'approved',
            ])
            ->assertRedirect();

        $checkin->refresh();
        $this->assertSame('approved', $checkin->approval_status);
        $this->assertSame($admin->id, $checkin->approved_by);
        $this->assertNotNull($checkin->approved_at);
    }

    public function test_admin_can_crud_users_and_cannot_delete_self(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@edrea.co.id')->firstOrFail();

        // Create
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Peserta Baru PKL',
                'email' => 'baru.pkl@edrea.co.id',
                'phone' => '081234567890',
                'password' => 'secret123',
                'role' => 'pkl',
                'institution_or_division' => 'SMK Negeri 1',
            ])
            ->assertRedirect();

        $created = User::where('email', 'baru.pkl@edrea.co.id')->firstOrFail();
        $this->assertSame('Peserta Baru PKL', $created->name);

        // Read (Index + Show page)
        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Peserta Baru PKL');

        $this->actingAs($admin)
            ->get(route('admin.users.show', $created))
            ->assertOk()
            ->assertSee('Peserta Baru PKL')
            ->assertSee('Riwayat Kehadiran');

        // Edit page
        $this->actingAs($admin)
            ->get(route('admin.users.edit', $created))
            ->assertOk()
            ->assertSee('Simpan Perubahan');

        // Update
        $this->actingAs($admin)
            ->put(route('admin.users.update', $created), [
                'name' => 'Peserta Update Magang',
                'email' => 'baru.pkl@edrea.co.id',
                'phone' => '081299998888',
                'role' => 'magang',
                'institution_or_division' => 'Magang Hub',
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.users.show', $created));

        $created->refresh();
        $this->assertSame('Peserta Update Magang', $created->name);
        $this->assertSame('magang', $created->role);
        $this->assertFalse($created->is_active);

        // Delete
        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $created))
            ->assertRedirect();

        $this->assertNull(User::find($created->id));

        // Cannot delete self
        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertSessionHasErrors('user');

        $this->assertNotNull(User::find($admin->id));
    }

    public function test_admin_can_generate_monthly_pdf_report(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@edrea.co.id')->firstOrFail();

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.pdf'));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
    }

    public function test_admin_can_inspect_checkin_details_photo_and_gps(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@edrea.co.id')->firstOrFail();
        $attendance = Attendance::firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.attendances.show', $attendance))
            ->assertOk()
            ->assertSee('Bukti Foto')
            ->assertSee('Peta Lokasi GPS Presensi')
            ->assertSee('Dalam Radius');
    }

    public function test_admin_reports_calculates_fee_from_approved_attendance_and_renders_daily_audit(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@edrea.co.id')->firstOrFail();
        $pkl = User::where('email', 'pkl@edrea.co.id')->firstOrFail();

        Attendance::where('user_id', $pkl->id)->update(['approval_status' => 'approved']);

        $this->actingAs($admin)
            ->get(route('admin.reports.index', [
                'month' => now()->month,
                'year' => now()->year,
            ]))
            ->assertOk()
            ->assertSee('Terlambat')
            ->assertSee('Hari Kerja')
            ->assertSee('Jam Kerja')
            ->assertSee('Sakit')
            ->assertSee('Izin')
            ->assertSee('Alpa')
            ->assertDontSee('Toleransi')
            ->assertDontSee('Tepat Waktu');

        $this->actingAs($admin)
            ->get(route('admin.reports.print', [
                'month' => now()->month,
                'year' => now()->year,
            ]))
            ->assertOk()
            ->assertSee('PT EDREA GLOBAL GROUP')
            ->assertSee('window.print()')
            ->assertSee('Lembar A4 Landscape');

        $this->actingAs($admin)
            ->get(route('admin.reports.show', [
                'user' => $pkl,
                'month' => now()->month,
                'year' => now()->year,
            ]))
            ->assertOk()
            ->assertSee('Rincian Kehadiran Harian');

        $pdfResponse = $this->actingAs($admin)
            ->get(route('admin.reports.pdf', [
                'month' => now()->month,
                'year' => now()->year,
            ]));

        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
    }

    public function test_admin_can_bulk_approve_pending_checkins(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@edrea.co.id')->firstOrFail();
        $pendingIds = Attendance::where('approval_status', 'pending')->pluck('id')->all();

        $this->assertGreaterThanOrEqual(2, count($pendingIds));

        $this->actingAs($admin)
            ->post(route('admin.approvals.bulk'), [
                'tab' => 'checkins',
                'decision' => 'approved',
                'ids' => $pendingIds,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, Attendance::whereIn('id', $pendingIds)->where('approval_status', 'pending')->count());
        $this->assertSame(count($pendingIds), Attendance::whereIn('id', $pendingIds)->where('approval_status', 'approved')->count());
    }

    public function test_admin_can_approve_overtime_and_it_shows_in_reports(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@edrea.co.id')->firstOrFail();
        $magang = User::where('email', 'magang@edrea.co.id')->firstOrFail();

        $ot = \App\Models\OvertimeRequest::create([
            'user_id' => $magang->id,
            'date' => now()->toDateString(),
            'start_time' => '17:00:00',
            'end_time' => '19:30:00',
            'overtime_minutes' => 150,
            'reason' => 'Menyelesaikan integrasi laporan.',
            'check_out_at' => now()->setTime(19, 30),
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.approvals.overtime.review', $ot), [
                'decision' => 'approved',
            ])
            ->assertSessionHasNoErrors();

        $ot->refresh();
        $this->assertSame('approved', $ot->status);

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['month' => now()->month, 'year' => now()->year]))
            ->assertOk()
            ->assertSee('Jam Lembur')
            ->assertSee('2 jam 30 menit');

        $this->actingAs($admin)
            ->get(route('admin.reports.print', ['month' => now()->month, 'year' => now()->year]))
            ->assertOk()
            ->assertSee('Jam Lembur')
            ->assertSee('2 jam 30 menit');
    }
}

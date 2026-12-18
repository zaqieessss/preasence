<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_api_full_flow_login_checkin_checkout_and_leave(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $this->getJson('/api/health')
            ->assertOk()
            ->assertJson(['status' => 'ok']);

        $loginRes = $this->postJson('/api/login', [
            'email' => 'magang@edrea.co.id',
            'password' => 'password123',
            'device_name' => 'android-test',
        ])->assertOk();

        $token = $loginRes->json('token');
        $this->assertNotEmpty($token);

        $user = User::where('email', 'magang@edrea.co.id')->firstOrFail();
        Attendance::where('user_id', $user->id)->delete();

        $monday = Carbon::now()->next(Carbon::MONDAY)->setTime(7, 50);
        $this->travelTo($monday);

        $this->withToken($token)
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('is_working_day_today', true)
            ->assertJsonPath('can_overtime', true);

        // Check-in with multipart camera photo
        $this->withToken($token)
            ->post('/api/attendances/check-in', [
                'latitude' => -6.2000100,
                'longitude' => 106.8166700,
                'photo' => UploadedFile::fake()->image('selfie-in.jpg'),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('attendance.check_in_status', 'on_time');

        // Check-out at 17:30 with overtime
        $this->travelTo($monday->copy()->setTime(17, 30));
        $this->withToken($token)
            ->post('/api/attendances/check-out', [
                'latitude' => -6.2000100,
                'longitude' => 106.8166700,
                'logbook_note' => 'Menyelesaikan API mobile.',
                'photo' => UploadedFile::fake()->image('selfie-out.jpg'),
                'is_overtime' => '1',
                'overtime_end_time' => '17:25',
                'overtime_reason' => 'Testing API lembur.',
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('attendance.overtime.overtime_minutes', 25);

        // Half-day leave + sick note follow-up
        $leaveRes = $this->withToken($token)
            ->postJson('/api/requests/leaves', [
                'type' => 'sick',
                'is_half_day' => true,
                'start_date' => $monday->toDateString(),
                'start_time' => '08:00',
                'end_time' => '12:00',
                'reason' => 'Periksa ke klinik, surat menyusul.',
            ])
            ->assertCreated()
            ->assertJsonPath('leave_request.is_half_day', true)
            ->assertJsonPath('leave_request.has_attachment', false);

        $leaveId = $leaveRes->json('leave_request.id');

        $this->withToken($token)
            ->post("/api/requests/leaves/{$leaveId}/attachment", [
                'attachment' => UploadedFile::fake()->image('surat-sakit.jpg'),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('leave_request.has_attachment', true);

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk();
    }
}

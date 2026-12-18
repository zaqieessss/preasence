<?php

namespace Tests\Feature;

use App\Models\PushNotification;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PushNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_worker_can_register_fcm_token_and_admin_can_send_custom_notification(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('role', 'admin')->firstOrFail();
        $worker = User::where('email', 'pkl@edrea.co.id')->firstOrFail();

        $token = $worker->createToken('android-test')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/fcm-token', [
                'fcm_token' => 'fake-fcm-device-token-12345',
            ])
            ->assertOk();

        $worker->refresh();
        $this->assertSame('fake-fcm-device-token-12345', $worker->fcm_token);
        $this->assertNotNull($worker->fcm_updated_at);

        $this->actingAs($admin)
            ->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertSee('Kirim Notifikasi Kustom (FCM)');

        $this->actingAs($admin)
            ->post(route('admin.notifications.send'), [
                'target_type' => 'user',
                'target_user_id' => $worker->id,
                'title' => 'Pengingat Uji Coba',
                'body' => 'Halo, silakan cek aplikasi Preasence Anda.',
            ])
            ->assertRedirect(route('admin.notifications.index'));

        $this->assertSame(1, PushNotification::count());
        $record = PushNotification::firstOrFail();
        $this->assertSame('Pengingat Uji Coba', $record->title);
        $this->assertSame(1, $record->recipients_count);
    }
}

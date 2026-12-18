<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_login_is_rate_limited_after_ten_attempts(): void
    {
        $user = User::factory()->create([
            'role' => 'magang',
            'is_active' => true,
        ]);

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertStatus(422);
        }

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_api_verify_otp_is_rate_limited_after_five_attempts(): void
    {
        $user = User::factory()->create([
            'role' => 'magang',
            'is_active' => true,
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/password/verify-otp', [
                'email' => $user->email,
                'otp' => '123456',
            ])->assertStatus(422);
        }

        $this->postJson('/api/password/verify-otp', [
            'email' => $user->email,
            'otp' => '123456',
        ])->assertStatus(429);
    }

    public function test_inactive_user_cannot_request_otp_or_use_existing_api_token(): void
    {
        $inactive = User::factory()->create([
            'role' => 'pkl',
            'is_active' => false,
        ]);

        $this->postJson('/api/password/forgot', [
            'email' => $inactive->email,
        ])->assertStatus(422);

        Sanctum::actingAs($inactive);

        $this->getJson('/api/me')->assertStatus(403);
    }

    public function test_deactivating_user_revokes_sanctum_tokens(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $worker = User::factory()->create(['role' => 'freelancer', 'is_active' => true]);

        $worker->createToken('mobile-app');
        $this->assertSame(1, $worker->tokens()->count());

        $this->actingAs($admin)
            ->patch(route('admin.users.toggle', $worker))
            ->assertRedirect();

        $this->assertFalse((bool) $worker->fresh()->is_active);
        $this->assertSame(0, $worker->tokens()->count());
    }
}

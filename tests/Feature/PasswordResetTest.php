<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\PreasenceOtpResetNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_reset_password_via_email_otp_and_cannot_bypass_otp(): void
    {
        Notification::fake();
        $this->seed(DatabaseSeeder::class);

        $user = User::where('email', 'magang@edrea.co.id')->firstOrFail();

        // 1. Unregistered email is rejected
        $this->post(route('password.email'), ['email' => 'tidakada@edrea.co.id'])
            ->assertSessionHasErrors('email');

        // 2. Cannot access reset-password directly without OTP verification
        $this->get(route('password.reset'))
            ->assertRedirect(route('password.request'));

        // 3. Valid email sends 6-digit OTP
        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.otp'));

        $capturedOtp = null;
        Notification::assertSentTo($user, PreasenceOtpResetNotification::class, function ($notification) use (&$capturedOtp) {
            $capturedOtp = $notification->otp;

            return strlen($capturedOtp) === 6;
        });

        $this->assertNotNull($capturedOtp);

        // 4. Wrong OTP is rejected
        $this->post(route('password.otp.verify'), ['otp' => '000000'])
            ->assertSessionHasErrors('otp');

        // 5. Correct OTP redirects to reset password form
        $this->post(route('password.otp.verify'), ['otp' => $capturedOtp])
            ->assertRedirect(route('password.reset'));

        // 6. Save new password
        $this->post(route('password.update'), [
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check('newpassword123', $user->password));

        // 7. Cannot reuse reset endpoint without fresh OTP verification
        $this->post(route('password.update'), [
            'password' => 'anotherpass123',
            'password_confirmation' => 'anotherpass123',
        ])->assertRedirect(route('password.request'));
    }
}

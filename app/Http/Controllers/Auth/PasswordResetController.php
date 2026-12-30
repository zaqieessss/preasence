<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\PreasenceOtpResetNotification;
use Carbon\Carbon;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function showForgotForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', $validated['email'])
            ->where('is_active', true)
            ->first();

        if (! $user) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Alamat email tersebut tidak terdaftar atau akun sedang nonaktif.']);
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($otp),
                'created_at' => now(),
            ]
        );

        $user->notify(new PreasenceOtpResetNotification($otp));

        $request->session()->forget('otp_verified_email');
        $request->session()->put('otp_reset_email', $user->email);

        return redirect()
            ->route('password.otp')
            ->with('status', 'Kode OTP 6 digit telah dikirim ke email '.$user->email.'.');
    }

    public function showOtpForm(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('otp_reset_email');
        if (! $email) {
            return redirect()->route('password.request');
        }

        return view('auth.verify-otp', compact('email'));
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $email = $request->session()->get('otp_reset_email');
        if (! $email) {
            return redirect()->route('password.request');
        }

        $validated = $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.digits' => 'Kode OTP harus berupa 6 digit angka.',
        ]);

        $emailKey = strtolower(trim($email));
        $attemptKey = 'otp_attempts:'.$emailKey;

        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (
            ! $record
            || Carbon::parse($record->created_at)->addMinutes(10)->isPast()
        ) {
            return back()->withErrors([
                'otp' => 'Kode OTP salah atau sudah kedaluwarsa (berlaku 10 menit).',
            ]);
        }

        if (! Hash::check($validated['otp'], $record->token)) {
            $attempts = Cache::increment($attemptKey);
            if ($attempts === 1) {
                Cache::put($attemptKey, 1, now()->addMinutes(15));
            }
            if ($attempts >= 5) {
                DB::table('password_reset_tokens')->where('email', $email)->delete();
                Cache::forget($attemptKey);

                return redirect()
                    ->route('password.request')
                    ->withErrors(['email' => 'Terlalu banyak percobaan OTP salah. Silakan minta kode OTP baru.']);
            }

            return back()->withErrors([
                'otp' => 'Kode OTP salah atau sudah kedaluwarsa (berlaku 10 menit).',
            ]);
        }

        Cache::forget($attemptKey);
        DB::table('password_reset_tokens')->where('email', $email)->delete();
        $request->session()->regenerate();
        $request->session()->put('otp_verified_email', $email);

        return redirect()->route('password.reset');
    }

    public function showResetForm(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('otp_verified_email');
        if (! $email) {
            return redirect()
                ->route('password.request')
                ->withErrors(['email' => 'Silakan verifikasi kode OTP terlebih dahulu.']);
        }

        return view('auth.reset-password', compact('email'));
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $email = $request->session()->get('otp_verified_email');
        if (! $email) {
            return redirect()
                ->route('password.request')
                ->withErrors(['email' => 'Sesi verifikasi OTP tidak ditemukan. Silakan ulangi permintaan OTP.']);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::where('email', $email)->where('is_active', true)->first();
        if (! $user) {
            return redirect()->route('password.request')->withErrors(['email' => 'Akun tidak ditemukan.']);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();
        $user->tokens()->delete();

        event(new PasswordReset($user));

        DB::table('password_reset_tokens')->where('email', $email)->delete();
        $request->session()->forget(['otp_reset_email', 'otp_verified_email']);

        return redirect()
            ->route('login')
            ->with('status', 'Password berhasil diperbarui. Silakan login menggunakan password baru Anda.');
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\PreasenceOtpResetNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::with(['workPolicy', 'officeLocation'])
            ->where('email', $validated['email'])
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Email atau password tidak sesuai.',
            ], 422);
        }

        if (isset($user->is_active) && ! $user->is_active) {
            return response()->json([
                'message' => 'Akun Anda sedang dinonaktifkan. Hubungi Admin.',
            ], 403);
        }

        $token = $user->createToken($validated['device_name'] ?? 'preasence-android')->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil.',
            'token' => $token,
            'user' => $this->formatUser($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Logout berhasil.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['workPolicy', 'officeLocation']);

        return response()->json([
            'user' => $this->formatUser($user),
        ]);
    }

    public function updateFcmToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'fcm_token' => ['required', 'string', 'max:4096'],
        ]);

        $request->user()->update([
            'fcm_token' => $validated['fcm_token'],
            'fcm_updated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Token FCM perangkat berhasil disimpan.',
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'institution_or_division' => ['nullable', 'string', 'max:150'],
            'password' => ['nullable', 'confirmed', Password::min(6)],
        ]);

        $user->name = $validated['name'];
        $user->phone = $validated['phone'] ?? $user->phone;
        $user->institution_or_division = $validated['institution_or_division'] ?? $user->institution_or_division;

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();
        $user->load(['workPolicy', 'officeLocation']);

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'user' => $this->formatUser($user),
        ]);
    }

    public function sendOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', $validated['email'])
            ->where('is_active', true)
            ->first();

        if (! $user) {
            return response()->json([
                'message' => 'Email tidak terdaftar atau akun sedang nonaktif.',
            ], 422);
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

        return response()->json([
            'message' => 'Kode OTP 6 digit telah dikirim ke email Anda.',
        ]);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'otp' => ['required', 'digits:6'],
        ]);

        $emailKey = strtolower(trim($validated['email']));
        $attemptKey = 'otp_attempts:'.$emailKey;

        $record = DB::table('password_reset_tokens')
            ->where('email', $validated['email'])
            ->first();

        if (! $record || ! $record->created_at || Carbon::parse($record->created_at)->addMinutes(10)->isPast()) {
            return response()->json([
                'message' => 'Kode OTP sudah kedaluwarsa. Silakan minta ulang.',
            ], 422);
        }

        if (! Hash::check($validated['otp'], $record->token)) {
            $attempts = Cache::increment($attemptKey);
            if ($attempts === 1) {
                Cache::put($attemptKey, 1, now()->addMinutes(15));
            }
            if ($attempts >= 5) {
                DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();
                Cache::forget($attemptKey);

                return response()->json([
                    'message' => 'Terlalu banyak percobaan OTP salah. Silakan minta kode OTP baru.',
                ], 422);
            }

            return response()->json([
                'message' => 'Kode OTP tidak sesuai.',
            ], 422);
        }

        Cache::forget($attemptKey);

        $resetToken = Str::random(40);
        DB::table('password_reset_tokens')
            ->where('email', $validated['email'])
            ->update([
                'token' => Hash::make($resetToken),
                'created_at' => now(),
            ]);

        return response()->json([
            'message' => 'OTP terverifikasi.',
            'reset_token' => $resetToken,
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'reset_token' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $validated['email'])
            ->first();

        if (
            ! $record
            || ! $record->created_at
            || Carbon::parse($record->created_at)->addMinutes(15)->isPast()
            || ! Hash::check($validated['reset_token'], $record->token)
        ) {
            return response()->json([
                'message' => 'Sesi reset password tidak valid atau sudah kedaluwarsa.',
            ], 422);
        }

        DB::transaction(function () use ($validated): void {
            $user = User::where('email', $validated['email'])
                ->where('is_active', true)
                ->lockForUpdate()
                ->firstOrFail();
            $user->update(['password' => $validated['password']]);
            $user->tokens()->delete();

            DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();
        });

        return response()->json([
            'message' => 'Password berhasil diperbarui. Silakan login kembali.',
        ]);
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'institution_or_division' => $user->institution_or_division,
            'supervisor_name' => $user->supervisor_name,
            'work_policy' => $user->workPolicy ? [
                'id' => $user->workPolicy->id,
                'name' => $user->workPolicy->name,
                'start_time' => $user->workPolicy->start_time,
                'end_time' => $user->workPolicy->end_time,
                'require_gps_radius' => (bool) $user->workPolicy->require_gps_radius,
                'require_logbook' => (bool) $user->workPolicy->require_logbook,
                'working_days' => $user->workPolicy->working_days ?? [1, 2, 3, 4, 5],
            ] : null,
            'office_location' => $user->officeLocation ? [
                'id' => $user->officeLocation->id,
                'name' => $user->officeLocation->name,
                'address' => $user->officeLocation->address,
                'latitude' => (float) $user->officeLocation->latitude,
                'longitude' => (float) $user->officeLocation->longitude,
                'radius_meters' => (int) $user->officeLocation->radius_meters,
            ] : null,
        ];
    }
}

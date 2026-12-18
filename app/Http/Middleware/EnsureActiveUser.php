<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && isset($user->is_active) && ! $user->is_active) {
            if ($request->is('api/*') || $request->expectsJson()) {
                $user->currentAccessToken()?->delete();

                return response()->json([
                    'message' => 'Akun Anda sedang nonaktif. Hubungi admin.',
                ], 403);
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda sedang nonaktif. Hubungi admin.',
            ]);
        }

        return $next($request);
    }
}

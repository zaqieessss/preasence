<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminOrSupervisor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isAdminOrSupervisor() || ! $user->is_active) {
            if ($user && $user->isWorker() && $user->is_active) {
                return redirect()->route('worker.dashboard');
            }

            if ($user) {
                auth()->logout();
            }

            return redirect()->route('login')->withErrors([
                'email' => 'Akses ditolak. Akun Anda tidak memiliki izin Admin atau Pembimbing.',
            ]);
        }

        return $next($request);
    }
}

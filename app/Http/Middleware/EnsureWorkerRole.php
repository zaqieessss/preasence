<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWorkerRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isWorker() || ! $user->is_active) {
            if ($user && ! $user->is_active) {
                auth()->logout();
            }

            return $user && $user->isAdminOrSupervisor()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('login')->withErrors([
                    'email' => 'Akses ditolak. Akun Anda tidak aktif atau tidak memiliki akses halaman peserta.',
                ]);
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\SeasonalThemeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return Auth::user()->isAdminOrSupervisor()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('worker.dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau password salah.']);
        }

        $user = Auth::user();

        if (! $user->is_active || (! $user->isAdminOrSupervisor() && ! $user->isWorker())) {
            Auth::logout();

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun Anda nonaktif atau tidak memiliki akses.']);
        }

        $request->session()->regenerate();

        if (SeasonalThemeService::activeTheme() !== null) {
            $request->session()->flash('just_logged_in', true);
        }

        $defaultRoute = $user->isAdminOrSupervisor()
            ? route('admin.dashboard')
            : route('worker.dashboard');

        return redirect()->intended($defaultRoute);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

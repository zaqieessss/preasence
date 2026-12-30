<?php

namespace App\Providers;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('auth-login', function (Request $request) {
            return Limit::perMinute(10)->by($request->path().'|'.$request->ip());
        });

        RateLimiter::for('auth-otp', function (Request $request) {
            $limits = [
                Limit::perMinutes(5, 5)->by($request->path().'|'.$request->ip()),
            ];

            $email = strtolower(trim((string) $request->input('email')));
            if ($email !== '') {
                $limits[] = Limit::perMinutes(10, 5)->by($request->path().'|email:'.$email);
            }

            return $limits;
        });

        View::composer('layouts.admin', function ($view): void {
            $pendingCheckins = Attendance::where('approval_status', 'pending')->count();
            $pendingCheckouts = Attendance::whereNotNull('check_out_at')->where('checkout_approval_status', 'pending')->count();
            $pendingLeaves = LeaveRequest::where('status', 'pending')->count();
            $pendingCorrections = AttendanceCorrection::where('status', 'pending')->count();
            $pendingOvertimes = OvertimeRequest::where('status', 'pending')->count();

            $view->with([
                'navPendingCount' => $pendingCheckins + $pendingCheckouts + $pendingLeaves + $pendingCorrections + $pendingOvertimes,
                'navPendingCheckins' => $pendingCheckins,
                'navPendingCheckouts' => $pendingCheckouts,
                'navPendingLeaves' => $pendingLeaves,
                'navPendingCorrections' => $pendingCorrections,
                'navPendingOvertimes' => $pendingOvertimes,
            ]);
        });
    }
}

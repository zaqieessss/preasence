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
            return Limit::perMinutes(5, 5)->by($request->path().'|'.$request->ip());
        });

        View::composer('layouts.admin', function ($view): void {
            $pendingCheckins = Attendance::where('approval_status', 'pending')->count();
            $pendingLeaves = LeaveRequest::where('status', 'pending')->count();
            $pendingCorrections = AttendanceCorrection::where('status', 'pending')->count();
            $pendingOvertimes = OvertimeRequest::where('status', 'pending')->count();

            $view->with([
                'navPendingCount' => $pendingCheckins + $pendingLeaves + $pendingCorrections + $pendingOvertimes,
                'navPendingCheckins' => $pendingCheckins,
                'navPendingLeaves' => $pendingLeaves,
                'navPendingCorrections' => $pendingCorrections,
                'navPendingOvertimes' => $pendingOvertimes,
            ]);
        });
    }
}

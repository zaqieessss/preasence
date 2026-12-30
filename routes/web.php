<?php

use App\Http\Controllers\Admin\ApprovalController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\CalendarController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Worker\AttendanceController as WorkerAttendanceController;
use App\Http\Controllers\Worker\DashboardController as WorkerDashboardController;
use App\Http\Controllers\Worker\ProfileController as WorkerProfileController;
use App\Http\Controllers\Worker\RequestController as WorkerRequestController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return auth()->user()->isAdminOrSupervisor()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('worker.dashboard');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:auth-login')->name('login.submit');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendOtp'])->middleware('throttle:auth-otp')->name('password.email');
    Route::get('/verify-otp', [PasswordResetController::class, 'showOtpForm'])->name('password.otp');
    Route::post('/verify-otp', [PasswordResetController::class, 'verifyOtp'])->middleware('throttle:auth-otp')->name('password.otp.verify');
    Route::get('/reset-password', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])->middleware('throttle:auth-otp')->name('password.update');
});

Route::post('/logout', [AdminAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'active', 'admin'])
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/live-sync', [DashboardController::class, 'liveSync'])->name('live-sync');
        Route::get('/attendances', [AttendanceController::class, 'index'])->name('attendances.index');
        Route::post('/attendances/manual', [AttendanceController::class, 'storeManual'])->name('attendances.store-manual');
        Route::get('/attendances/{attendance}', [AttendanceController::class, 'show'])->name('attendances.show');
        Route::patch('/attendances/{attendance}/times', [AttendanceController::class, 'updateTimes'])->name('attendances.update-times');

        Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
        Route::post('/approvals/bulk', [ApprovalController::class, 'bulkReview'])->name('approvals.bulk');
        Route::post('/approvals/checkins/{attendance}', [ApprovalController::class, 'reviewCheckin'])->name('approvals.checkins.review');
        Route::post('/approvals/checkouts/{attendance}', [ApprovalController::class, 'reviewCheckout'])->name('approvals.checkouts.review');
        Route::post('/approvals/leaves/{leaveRequest}', [ApprovalController::class, 'reviewLeave'])->name('approvals.leaves.review');
        Route::post('/approvals/corrections/{correction}', [ApprovalController::class, 'reviewCorrection'])->name('approvals.corrections.review');
        Route::post('/approvals/overtime/{overtimeRequest}', [ApprovalController::class, 'reviewOvertime'])->name('approvals.overtime.review');
        Route::patch('/overtimes/{overtimeRequest}/times', [ApprovalController::class, 'updateOvertimeTimes'])->name('overtimes.update-times');

        Route::middleware('admin.only')->group(function () {
            Route::get('/users', [UserController::class, 'index'])->name('users.index');
            Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
            Route::post('/users', [UserController::class, 'store'])->name('users.store');
            Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
            Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
            Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
            Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
            Route::patch('/users/{user}/toggle', [UserController::class, 'toggleStatus'])->name('users.toggle');

            Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
            Route::post('/notifications', [NotificationController::class, 'send'])->name('notifications.send');

            Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
            Route::put('/settings/policies/{policy}', [SettingController::class, 'updatePolicy'])->name('settings.policies.update');
            Route::put('/settings/locations/{location}', [SettingController::class, 'updateLocation'])->name('settings.locations.update');
            Route::put('/settings/seasonal-theme', [SettingController::class, 'updateSeasonalTheme'])->name('settings.seasonal.update');
            Route::post('/settings/holidays', [SettingController::class, 'storeHoliday'])->name('settings.holidays.store');
            Route::delete('/settings/holidays/{holiday}', [SettingController::class, 'destroyHoliday'])->name('settings.holidays.destroy');
        });

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/print', [ReportController::class, 'printPreview'])->name('reports.print');
        Route::get('/reports/pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');
        Route::get('/reports/{user}', [ReportController::class, 'show'])->name('reports.show');

        Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
        Route::post('/calendar', [CalendarController::class, 'store'])->name('calendar.store');
        Route::delete('/calendar/{holiday}', [CalendarController::class, 'destroy'])->name('calendar.destroy');
    });

Route::prefix('app')
    ->name('worker.')
    ->middleware(['auth', 'active', 'worker'])
    ->group(function () {
        Route::get('/dashboard', [WorkerDashboardController::class, 'index'])->name('dashboard');
        Route::get('/live-sync', [WorkerDashboardController::class, 'liveSync'])->name('live-sync');
        Route::get('/attendances', [WorkerAttendanceController::class, 'index'])->name('attendances.index');
        Route::post('/attendances/check-in', [WorkerAttendanceController::class, 'checkIn'])->name('attendances.check-in');
        Route::post('/attendances/check-out', [WorkerAttendanceController::class, 'checkOut'])->name('attendances.check-out');
        Route::post('/overtimes/start', [WorkerAttendanceController::class, 'startOvertime'])->name('overtimes.start');
        Route::post('/overtimes/{overtimeRequest}/finish', [WorkerAttendanceController::class, 'finishOvertime'])->name('overtimes.finish');

        Route::get('/requests', [WorkerRequestController::class, 'index'])->name('requests.index');
        Route::post('/requests/leaves', [WorkerRequestController::class, 'storeLeave'])->name('requests.leaves.store');
        Route::post('/requests/leaves/{leaveRequest}/attachment', [WorkerRequestController::class, 'uploadLeaveAttachment'])->name('requests.leaves.attachment');
        Route::post('/requests/corrections', [WorkerRequestController::class, 'storeCorrection'])->name('requests.corrections.store');
        Route::post('/requests/overtimes', [WorkerRequestController::class, 'storeOvertime'])->name('requests.overtimes.store');
        Route::post('/requests/overtimes/{overtimeRequest}/proof', [WorkerRequestController::class, 'uploadOvertimeProof'])->name('requests.overtimes.proof');

        Route::get('/profile', [WorkerProfileController::class, 'show'])->name('profile.show');
        Route::put('/profile', [WorkerProfileController::class, 'update'])->name('profile.update');
    });

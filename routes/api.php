<?php

use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\RequestController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'app' => 'Preasence API']));

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth-login');
Route::post('/password/forgot', [AuthController::class, 'sendOtp'])->middleware('throttle:auth-otp');
Route::post('/password/verify-otp', [AuthController::class, 'verifyOtp'])->middleware('throttle:auth-otp');
Route::post('/password/reset', [AuthController::class, 'resetPassword'])->middleware('throttle:auth-otp');

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::post('/fcm-token', [AuthController::class, 'updateFcmToken']);

    Route::get('/dashboard', [AttendanceController::class, 'dashboard']);
    Route::get('/live-sync', [AttendanceController::class, 'liveSync']);
    Route::get('/attendances', [AttendanceController::class, 'index']);
    Route::post('/attendances/check-in', [AttendanceController::class, 'checkIn']);
    Route::post('/attendances/check-out', [AttendanceController::class, 'checkOut']);
    Route::post('/overtimes/start', [AttendanceController::class, 'startOvertime']);
    Route::post('/overtimes/{overtimeRequest}/finish', [AttendanceController::class, 'finishOvertime']);

    Route::get('/requests', [RequestController::class, 'index']);
    Route::post('/requests/leaves', [RequestController::class, 'storeLeave']);
    Route::post('/requests/leaves/{leaveRequest}/attachment', [RequestController::class, 'uploadLeaveAttachment']);
    Route::post('/requests/corrections', [RequestController::class, 'storeCorrection']);
    Route::post('/requests/overtimes', [RequestController::class, 'storeOvertime']);
    Route::post('/requests/overtimes/{overtimeRequest}/proof', [RequestController::class, 'uploadOvertimeProof']);
});

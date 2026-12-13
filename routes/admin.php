<?php

use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\ModerationController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\SecurityController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Middleware\EnsureStaffActive;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('login', [LoginController::class, 'show']);
        Route::post('login', [LoginController::class, 'login'])->middleware('throttle:10,1');
    });

    Route::middleware(['auth:admin', EnsureStaffActive::class])->group(function () {
        Route::get('reports', [ModerationController::class, 'index']);
        Route::post('reports/{post}', [ModerationController::class, 'decide']);
        Route::post('blocks/{block}/lift', [ModerationController::class, 'unblock']);
        Route::get('staff', [StaffController::class, 'index']);
        Route::post('staff', [StaffController::class, 'store']);
        Route::post('staff/{staff}/toggle', [StaffController::class, 'toggle']);
        Route::post('staff/{staff}/reset-two-factor', [StaffController::class, 'resetTwoFactor']);
        Route::get('services', [ServiceController::class, 'index']);
        Route::post('services/mail/test', [ServiceController::class, 'testMail'])->middleware('throttle:5,1');
        Route::post('services/{code}', [ServiceController::class, 'update']);
        Route::get('security', [SecurityController::class, 'show']);
        Route::post('security/start', [SecurityController::class, 'start']);
        Route::post('security/confirm', [SecurityController::class, 'confirm']);
        Route::post('security/disable', [SecurityController::class, 'disable']);
        Route::post('logout', [LoginController::class, 'logout']);
        Route::get('/', [ReviewController::class, 'accounts']);
        Route::get('accounts/{party}', [ReviewController::class, 'account']);
        Route::post('accounts/{party}', [ReviewController::class, 'decide']);
        Route::get('vehicles', [ReviewController::class, 'vehicles']);
        Route::post('vehicles/{vehicle}', [ReviewController::class, 'decideVehicle']);
        Route::get('documents/{document}', [ReviewController::class, 'document']);
        Route::get('audit', [ReviewController::class, 'audit']);
    });
});

<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DocumentController;
use App\Http\Controllers\Admin\DriverController;
use App\Http\Controllers\Admin\LoadController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\ModerationController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\TripController;
use App\Http\Controllers\Admin\TruckController;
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
        Route::get('services', [ServiceController::class, 'index']);
        Route::post('services/mail/test', [ServiceController::class, 'testMail'])->middleware('throttle:5,1');
        Route::post('services/{code}', [ServiceController::class, 'update']);
        Route::get('profile', [ProfileController::class, 'show']);
        Route::post('profile', [ProfileController::class, 'update'])->middleware('throttle:10,1');
        Route::post('profile/password', [ProfileController::class, 'password'])->middleware('throttle:10,1');
        Route::post('logout', [LoginController::class, 'logout']);
        Route::get('/', DashboardController::class);
        Route::get('accounts', [ReviewController::class, 'accounts']);
        Route::get('accounts/{party}', [ReviewController::class, 'account']);
        Route::post('accounts/{party}', [ReviewController::class, 'decide']);
        Route::get('loads', [LoadController::class, 'index']);
        Route::get('loads/{load}', [LoadController::class, 'show']);
        Route::post('loads/{load}/cancel', [LoadController::class, 'cancel']);
        Route::get('trucks', [TruckController::class, 'index']);
        Route::post('trucks/{vehicle}/toggle', [TruckController::class, 'toggle']);
        Route::get('drivers', [DriverController::class, 'index']);
        Route::get('drivers/{driver}', [DriverController::class, 'show']);
        Route::post('drivers/{driver}', [DriverController::class, 'decide']);
        Route::get('trips', [TripController::class, 'index']);
        Route::get('vehicles', [ReviewController::class, 'vehicles']);
        Route::post('vehicles/{vehicle}', [ReviewController::class, 'decideVehicle']);
        Route::get('documents', [DocumentController::class, 'index']);
        Route::get('documents/{document}', [DocumentController::class, 'show']);
        Route::post('documents/{document}', [DocumentController::class, 'decide']);
        Route::post('verifications/{verification}', [DocumentController::class, 'decideVerification']);
        Route::get('audit', [ReviewController::class, 'audit']);
    });
});

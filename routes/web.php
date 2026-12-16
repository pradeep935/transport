<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\ForgotController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\MyDocumentController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Home'))->name('home');
Route::get('join', fn () => Inertia::render('Public/Join'))->name('join');
Route::get('partners', [PublicController::class, 'partners']);
Route::get('partners/{slug}', [PublicController::class, 'partner']);

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisterController::class, 'show'])->name('register');
    Route::get('login', [LoginController::class, 'show'])->name('login');
    Route::get('forgot', [ForgotController::class, 'show'])->name('forgot');

    // Per IP address. The stricter limits per mobile / email are in OtpService and LoginController.
    Route::middleware('throttle:30,1')->group(function () {
        Route::post('register', [RegisterController::class, 'start']);
        Route::post('register/resend', [RegisterController::class, 'resend']);
        Route::post('register/verify', [RegisterController::class, 'verify']);
        Route::post('register/restart', [RegisterController::class, 'restart']);
        Route::post('register/complete', [RegisterController::class, 'complete']);

        Route::post('login', [LoginController::class, 'password']);
        Route::post('login/otp', [LoginController::class, 'sendOtp']);
        Route::post('login/otp/verify', [LoginController::class, 'verifyOtp']);
        Route::post('login/otp/change', [LoginController::class, 'changeNumber']);

        Route::post('forgot/send', [ForgotController::class, 'send']);
        Route::post('forgot/password', [ForgotController::class, 'reset']);
        Route::post('forgot/user-id', [ForgotController::class, 'userId']);
        Route::post('forgot/restart', [ForgotController::class, 'restart']);
    });
});

Route::middleware('auth')->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('driver', [DriverController::class, 'show']);
    Route::post('driver/messages/{conversation}', [DriverController::class, 'message'])->middleware('throttle:60,1');
    Route::post('logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('account', [AccountController::class, 'show']);
    Route::post('account/password', [AccountController::class, 'password'])->middleware('throttle:10,1');
    Route::get('my-documents', [MyDocumentController::class, 'index']);
    Route::post('my-documents/{document}', [MyDocumentController::class, 'store'])->middleware('throttle:20,1');
    Route::post('language', [DashboardController::class, 'language']);

    // Profile and KYC after sign-up.
    Route::get('onboarding', [OnboardingController::class, 'start'])->name('onboarding');
    Route::get('onboarding/file/{field}', [OnboardingController::class, 'file']);
    Route::get('onboarding/{step}', [OnboardingController::class, 'show']);
    Route::post('onboarding/dashboard', [OnboardingController::class, 'dashboard']);
    Route::post('onboarding/aadhaar/fetch', [OnboardingController::class, 'aadhaar'])->middleware('throttle:10,1');
    Route::post('onboarding/licence/fetch', [OnboardingController::class, 'licence'])->middleware('throttle:10,1');
    Route::post('onboarding/{step}', [OnboardingController::class, 'save'])->middleware('throttle:60,1');
});

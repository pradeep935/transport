<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\MyDocumentController;
use App\Http\Controllers\Workspace\CommunityController;
use App\Http\Controllers\Workspace\CompanyController;
use App\Http\Controllers\Workspace\FleetController;
use App\Http\Controllers\Workspace\LoadController;
use App\Http\Controllers\Workspace\MessageController;
use App\Http\Controllers\Workspace\PageController;
use App\Http\Controllers\Workspace\TripController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'workspace'])->prefix('app')->group(function () {
    Route::get('home', [PageController::class, 'home']);
    Route::get('community', [CommunityController::class, 'index']);
    Route::get('account', [AccountController::class, 'show']);
    Route::get('more', [PageController::class, 'more']);
    Route::get('my-documents', [MyDocumentController::class, 'index']);

    Route::get('loads', [PageController::class, 'loads'])->middleware('workspace:loads');
    Route::get('loads/{load}', [PageController::class, 'load'])->middleware('workspace:loads');
    Route::get('loads/{load}/assign', [PageController::class, 'assign'])->middleware('workspace:assignments');
    Route::get('create-load', [PageController::class, 'createLoad'])->middleware('workspace:loads');
    Route::get('track', [PageController::class, 'track'])->middleware('workspace:trips');
    Route::get('trips', [PageController::class, 'trips'])->middleware('workspace:trips');
    Route::get('analytics', [PageController::class, 'analytics'])->middleware('workspace:overview');
    Route::get('payments', [PageController::class, 'payments'])->middleware('workspace:payments');
    Route::get('post-truck', [PageController::class, 'postTruck'])->middleware('workspace:vehicles');
    Route::get('fleet', [PageController::class, 'fleet'])->middleware('workspace:vehicles');
    Route::get('messages', [MessageController::class, 'index'])->middleware('workspace:messages');
    Route::get('documents/{document}', [FleetController::class, 'document']);
    Route::get('posts/{post}/media', [CommunityController::class, 'media']);

    Route::get('company/profile', [CompanyController::class, 'profile'])->middleware('workspace:profile');
    Route::get('company/representatives', [CompanyController::class, 'representatives'])->middleware('workspace:representatives');
    Route::get('company/assignments', [CompanyController::class, 'assignments'])->middleware('workspace:assignments');
    Route::get('company/documents', [CompanyController::class, 'documents'])->middleware('workspace:documents');
    Route::get('company/audit', [CompanyController::class, 'audit'])->middleware('workspace:audit');
    Route::get('dashboard', [PageController::class, 'dashboard']);

    // Writing anything that others act on waits for account approval.
    Route::middleware(['approved', 'throttle:60,1', 'record'])->group(function () {
        Route::post('company/profile', [CompanyController::class, 'updateProfile'])->middleware('workspace:profile');
        Route::middleware('workspace:representatives')->group(function () {
            Route::post('company/representatives/otp', [CompanyController::class, 'representativeOtp']);
            Route::post('company/representatives', [CompanyController::class, 'addRepresentative']);
            Route::post('company/representatives/{member}', [CompanyController::class, 'updateRepresentative']);
            Route::post('company/representatives/{member}/toggle', [CompanyController::class, 'toggleRepresentative']);
        });
        Route::post('company/assignments', [CompanyController::class, 'assign'])->middleware('workspace:assignments');
        Route::post('company/documents', [CompanyController::class, 'uploadDocument'])->middleware('workspace:documents');

        Route::post('loads', [LoadController::class, 'store'])->middleware('workspace:loads');
        Route::post('loads/{load}/bid', [LoadController::class, 'bid']);
        Route::post('loads/{load}/dismiss', [LoadController::class, 'dismiss']);
        Route::post('loads/{load}/bids/{bid}/accept', [LoadController::class, 'accept']);
        Route::post('loads/{load}/bids/{bid}/reject', [LoadController::class, 'reject']);
        Route::post('loads/{load}/raise', [LoadController::class, 'raise']);

        Route::middleware('workspace:assignments')->group(function () {
            Route::post('trips/{trip}/vehicle', [TripController::class, 'vehicle']);
            Route::post('trips/{trip}/driver', [TripController::class, 'driver']);
            Route::post('trips/{trip}/consent', [TripController::class, 'consent']);
            Route::post('trips/{trip}/otp/send', [TripController::class, 'sendOtp']);
            Route::post('trips/{trip}/otp', [TripController::class, 'verifyOtp']);
            Route::post('trips/{trip}/advance', [TripController::class, 'advance']);
            Route::post('trips/{trip}/eway', [TripController::class, 'eway']);
            Route::post('trips/{trip}/start', [TripController::class, 'start']);
        });
        Route::post('trips/{trip}/expenses', [TripController::class, 'expense']);
        Route::post('trips/{trip}/deliver', [TripController::class, 'deliver']);
        Route::post('trips/{trip}/pod', [TripController::class, 'pod']);
        Route::post('trips/{trip}/pay', [TripController::class, 'pay']);

        Route::post('vehicles', [FleetController::class, 'storeVehicle'])->middleware('workspace:vehicles');
        Route::post('vehicles/{vehicle}/status', [FleetController::class, 'vehicleStatus'])->middleware('workspace:vehicles');
        Route::post('post-truck', [FleetController::class, 'postTruck'])->middleware('workspace:vehicles');
        Route::middleware('workspace:drivers')->group(function () {
            Route::post('drivers/otp', [FleetController::class, 'driverOtp']);
            Route::post('drivers', [FleetController::class, 'addDriver']);
            Route::post('driver-requests/{association}', [FleetController::class, 'decide']);
        });

        Route::post('posts', [CommunityController::class, 'store']);
        Route::post('posts/{post}/like', [CommunityController::class, 'like']);
        Route::post('posts/{post}/comments', [CommunityController::class, 'comment']);
        Route::post('posts/{post}/delete', [CommunityController::class, 'destroy']);
        Route::post('posts/{post}/report', [CommunityController::class, 'report']);
        Route::post('messages/{conversation}', [MessageController::class, 'store'])->middleware('workspace:messages');
    });
});

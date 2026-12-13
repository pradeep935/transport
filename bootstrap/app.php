<?php

use App\Http\Middleware\EnsureApproved;
use App\Http\Middleware\EnsureWorkspace;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RecordActivity;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        then: function () {
            foreach (['workspace', 'admin'] as $file) {
                Route::middleware('web')->group(base_path("routes/$file.php"));
            }
        },
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'workspace' => EnsureWorkspace::class,
            'approved' => EnsureApproved::class,
            'record' => RecordActivity::class,
        ]);
        $middleware->web(append: [HandleInertiaRequests::class]);
        // Staff and customers have separate logins.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin', 'admin/*') ? '/admin/login' : '/login');
        $middleware->redirectUsersTo(fn (Request $request) => $request->is('admin', 'admin/*') ? '/admin' : '/dashboard');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Service keys typed in the admin panel are never written to the session.
        $exceptions->dontFlash('values');
        // Expired page or too many requests: go back with a message instead of an error screen.
        $exceptions->respond(function ($response) {
            $message = [419 => 'The page expired. Please try again.', 429 => 'Too many requests. Please wait a minute.'][$response->getStatusCode()] ?? null;

            return $message ? back()->with('status', $message) : $response;
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

<?php

namespace App\Providers;

use App\Services\Otp\OtpSender;
use App\Services\Otp\SettingsOtpSender;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(OtpSender::class, SettingsOtpSender::class);
    }

    public function boot(): void
    {
        Password::defaults(fn () => Password::min(8)->letters()->numbers());
    }
}

<?php

namespace App\Services\Otp;

use App\Enums\OtpChannel;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/** Stand-in until an SMS / email provider is chosen. Refuses to run anywhere but a developer machine. */
class LogOtpSender implements OtpSender
{
    public function send(OtpChannel $channel, string $destination, string $code): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('No OTP provider is configured.');
        }

        Log::channel('otp')->info("OTP for {$channel->name} {$destination}: {$code}");
    }
}

<?php

namespace App\Services\Otp;

use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class OtpService
{
    public function __construct(private OtpSender $sender) {}

    public static function channelFor(string $destination): OtpChannel
    {
        return str_contains($destination, '@') ? OtpChannel::Email : OtpChannel::Sms;
    }

    /**
     * Send a new code. With $deliver false nothing is sent, but the same limits apply, so a caller
     * cannot tell from the response whether an account exists.
     */
    public function send(string $destination, OtpPurpose $purpose, ?int $userId = null, bool $deliver = true): void
    {
        $cooldown = "otp-wait:{$purpose->value}:{$destination}";
        $hourly = "otp-hour:{$destination}";

        if (RateLimiter::tooManyAttempts($cooldown, 1)) {
            throw ValidationException::withMessages(['otp' => 'Please wait '.RateLimiter::availableIn($cooldown).' seconds before asking for another OTP.']);
        }

        if (RateLimiter::tooManyAttempts($hourly, config('otp.max_per_hour'))) {
            throw ValidationException::withMessages(['otp' => 'Too many OTP requests. Please try again later.']);
        }

        RateLimiter::hit($cooldown, config('otp.resend_seconds'));
        RateLimiter::hit($hourly, 3600);

        // Only the newest code is ever valid.
        OtpCode::expire($destination, $purpose->value);

        if (! $deliver) {
            return;
        }

        $channel = self::channelFor($destination);
        $testCode = $channel === OtpChannel::Sms && in_array($purpose, [OtpPurpose::Register, OtpPurpose::TripStart], true)
            ? config('otp.mobile_test_code') : null;
        $code = $testCode ? (string) $testCode : str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        OtpCode::create([
            'user_id' => $userId, 'otp_channel_id' => $channel->value, 'destination' => $destination,
            'otp_purpose_id' => $purpose->value, 'code_hash' => Hash::make($code),
            'expires_at' => date('Y-m-d H:i:s', time() + config('otp.ttl_seconds')),
        ]);

        if (! $testCode) {
            $this->sender->send($channel, $destination, $code);
        }
    }

    /** A code works once, before it expires, within the allowed number of tries. */
    public function verify(string $destination, OtpPurpose $purpose, string $code): bool
    {
        $row = OtpCode::open($destination, $purpose->value)->latest('id')->first();

        // The try is counted before the code is checked.
        if (! $row || ! OtpCode::countTry($row->id, config('otp.max_attempts')) || ! Hash::check($code, $row->code_hash)) {
            return false;
        }

        return OtpCode::markUsed($row->id);
    }
}

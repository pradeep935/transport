<?php

namespace App\Services\Otp;

use App\Enums\OtpChannel;
use App\Models\ServiceSetting;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Email OTPs go through the account in the admin panel. Without one, and for SMS until a provider
 * is connected, the code goes to the log, which works on developer machines only.
 */
class SettingsOtpSender implements OtpSender
{
    public function __construct(private ServiceMail $mail, private LogOtpSender $log) {}

    public function send(OtpChannel $channel, string $destination, string $code): void
    {
        if ($channel !== OtpChannel::Email || ! ServiceSetting::active('mail')) {
            $this->log->send($channel, $destination, $code);

            return;
        }

        try {
            $this->mail->send($destination, 'Your Wheeltrack OTP', "Your OTP is $code. It is valid for ".intdiv(config('otp.ttl_seconds'), 60).' minutes. Do not share it with anyone.');
        } catch (Throwable $e) {
            report($e);

            throw ValidationException::withMessages(['otp' => 'The OTP email could not be sent. Please try again later.']);
        }
    }
}

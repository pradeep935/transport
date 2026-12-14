<?php

namespace App\Services\Otp;

use App\Enums\OtpChannel;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Email OTPs go through the admin panel's SMTP account or PHP mail(). Without either, and for SMS until a provider
 * is connected, the code goes to the log, which works on developer machines only.
 */
class SettingsOtpSender implements OtpSender
{
    public function __construct(private ServiceMail $mail, private LogOtpSender $log) {}

    public function send(OtpChannel $channel, string $destination, string $code): void
    {
        if ($channel !== OtpChannel::Email || ! ServiceMail::ready()) {
            // Only a developer machine can read the code from the log; elsewhere say so on the form.
            if (! app()->environment('local', 'testing')) {
                report(new RuntimeException("No {$channel->name} OTP provider is configured."));

                throw ValidationException::withMessages(['otp' => 'OTP sending is not set up yet. Please contact Wheeltrack support.']);
            }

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

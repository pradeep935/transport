<?php

namespace App\Services\Otp;

use App\Models\ServiceSetting;
use Illuminate\Support\Facades\Mail;

/** Sends through the SMTP account saved in the admin panel. */
class ServiceMail
{
    public function send(string $to, string $subject, string $text): void
    {
        $saved = ServiceSetting::active('mail');
        $port = (int) ($saved['port'] ?? 587);

        config(['mail.mailers.service' => [
            'transport' => 'smtp', 'scheme' => $port === 465 ? 'smtps' : 'smtp', 'host' => $saved['host'] ?? '', 'port' => $port,
            'username' => $saved['username'] ?? null, 'password' => $saved['password'] ?? null, 'timeout' => 15,
        ]]);
        // The settings may have changed since this mailer was last built.
        Mail::purge('service');

        Mail::mailer('service')->to($to)->send(new TextMail($subject, $text, $saved['from_address'] ?? $saved['username'] ?? '', $saved['from_name'] ?? config('app.name')));
    }
}

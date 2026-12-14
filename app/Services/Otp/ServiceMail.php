<?php

namespace App\Services\Otp;

use App\Models\ServiceSetting;
use Illuminate\Support\Facades\Mail;

/** Sends through the SMTP account saved in the admin panel, or through PHP mail() when there is none. */
class ServiceMail
{
    public function __construct(private PhpMail $php) {}

    public static function ready(): bool
    {
        return ServiceSetting::active('mail') || config('otp.php_mail_from');
    }

    public function send(string $to, string $subject, string $text): void
    {
        $saved = ServiceSetting::active('mail');

        if (! $saved) {
            $this->php->send($to, $subject, $text, config('otp.php_mail_from'), config('app.name'));

            return;
        }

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

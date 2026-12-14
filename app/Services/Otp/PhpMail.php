<?php

namespace App\Services\Otp;

use RuntimeException;

/** The hosting server's own mail(), for a site with no SMTP account yet. */
class PhpMail
{
    public function send(string $to, string $subject, string $text, string $from, string $fromName): void
    {
        $headers = [
            'From' => '"'.addcslashes(preg_replace('/[\r\n]+/', ' ', $fromName), '"\\')."\" <{$from}>",
            'MIME-Version' => '1.0',
            'Content-Type' => 'text/plain; charset=UTF-8',
        ];

        // -f makes the bounce address match the sender, which hosts and spam filters expect.
        if (! mail($to, $subject, $text, $headers, '-f'.escapeshellarg($from))) {
            throw new RuntimeException('The server did not accept the email.');
        }
    }
}

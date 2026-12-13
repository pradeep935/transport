<?php

namespace App\Services\Otp;

use App\Enums\OtpChannel;

interface OtpSender
{
    public function send(OtpChannel $channel, string $destination, string $code): void;
}

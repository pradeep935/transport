<?php

namespace App\Enums;

/** Row IDs of the `otp_channels` table. */
enum OtpChannel: int
{
    case Sms = 1;
    case Email = 2;
}

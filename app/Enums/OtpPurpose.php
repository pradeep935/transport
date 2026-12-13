<?php

namespace App\Enums;

/** Row IDs of the `otp_purposes` table. */
enum OtpPurpose: int
{
    case Register = 1;
    case Login = 2;
    case ForgotPassword = 3;
    case TripStart = 4;
}

<?php

namespace App\Enums;

/** Row IDs of the `signup_types` table. */
enum SignupType: int
{
    case Driver = 1;
    case Transporter = 2;
    case Manufacturer = 3;
}

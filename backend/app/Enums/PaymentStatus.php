<?php

namespace App\Enums;

/** Row IDs of the `payment_statuses` table. */
enum PaymentStatus: int
{
    case Initiated = 1;
    case Success = 2;
    case Failed = 3;
    case Refunded = 4;
}

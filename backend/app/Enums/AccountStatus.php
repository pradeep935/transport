<?php

namespace App\Enums;

/** Row IDs of the `account_statuses` table. */
enum AccountStatus: int
{
    case Draft = 1;
    case PendingReview = 2;
    case InfoRequired = 3;
    case Rejected = 4;
    case Approved = 5;
    case Suspended = 6;
}

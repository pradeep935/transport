<?php

namespace App\Enums;

/** Row IDs of the `bid_statuses` table. */
enum BidStatus: int
{
    case Pending = 1;
    case Accepted = 2;
    case Rejected = 3;
    case Withdrawn = 4;
    case Expired = 5;
}

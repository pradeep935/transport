<?php

namespace App\Enums;

/** Row IDs of the `verification_statuses` table. */
enum VerificationStatus: int
{
    case NotStarted = 1;
    case Pending = 2;
    case UnderReview = 3;
    case Verified = 4;
    case Failed = 5;
    case Rejected = 6;
}

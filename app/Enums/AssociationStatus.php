<?php

namespace App\Enums;

/** Row IDs of the `association_statuses` table. */
enum AssociationStatus: int
{
    case Pending = 1;
    case Approved = 2;
    case Rejected = 3;
    case Removed = 4;
    case Withdrawn = 5;
}

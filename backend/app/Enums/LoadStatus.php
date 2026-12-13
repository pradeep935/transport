<?php

namespace App\Enums;

/** Row IDs of the `load_statuses` table. */
enum LoadStatus: int
{
    case Draft = 1;
    case Open = 2;
    case Awarded = 3;
    case InTrip = 4;
    case Delivered = 5;
    case Cancelled = 6;
    case Expired = 7;
}

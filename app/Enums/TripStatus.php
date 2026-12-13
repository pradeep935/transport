<?php

namespace App\Enums;

/** Row IDs of the `trip_statuses` table. */
enum TripStatus: int
{
    case Assigned = 1;
    case DocumentsPending = 2;
    case Ready = 3;
    case Started = 4;
    case AtLoading = 5;
    case InTransit = 6;
    case AtUnloading = 7;
    case Delivered = 8;
    case Closed = 9;
    case Cancelled = 10;
}

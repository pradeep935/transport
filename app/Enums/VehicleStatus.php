<?php

namespace App\Enums;

/** Row IDs of the `vehicle_statuses` table. */
enum VehicleStatus: int
{
    case Available = 1;
    case OnTrip = 2;
    case Loading = 3;
    case Unloading = 4;
    case Holding = 5;
    case Breakdown = 6;
    case Maintenance = 7;
    case Inactive = 8;
}

<?php

namespace App\Enums;

/** Row IDs of the `duty_statuses` table. */
enum DutyStatus: int
{
    case Active = 1;
    case Rest = 2;
    case Break = 3;
    case Shutdown = 4;
    case OnLeave = 5;
}

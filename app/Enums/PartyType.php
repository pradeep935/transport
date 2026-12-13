<?php

namespace App\Enums;

/** Row IDs of the `party_types` table. */
enum PartyType: int
{
    case Manufacturer = 1;
    case Transporter = 2;
    case OwnerDriver = 3;
}

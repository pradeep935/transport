<?php

namespace App\Enums;

/**
 * Row IDs of the `party_types` table. The business partner types (4 to 7) are listed for the admin
 * filters; there is no sign-up or workspace for them yet.
 */
enum PartyType: int
{
    case Manufacturer = 1;
    case Transporter = 2;
    case OwnerDriver = 3;
    case PartnerOemParts = 4;
    case PartnerInsurance = 5;
    case PartnerGps = 6;
    case PartnerVehicleManufacturer = 7;
}

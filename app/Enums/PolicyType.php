<?php

namespace App\Enums;

/** Row IDs of the `policy_types` table. */
enum PolicyType: int
{
    case Terms = 1;
    case Privacy = 2;
    case AadhaarConsent = 3;
    case CompanyTerms = 4;
    case CompanyPrivacy = 5;
}

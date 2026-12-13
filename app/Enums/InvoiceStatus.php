<?php

namespace App\Enums;

/** Row IDs of the `invoice_statuses` table. */
enum InvoiceStatus: int
{
    case Pending = 1;
    case PartiallyPaid = 2;
    case Paid = 3;
    case Overdue = 4;
    case Cancelled = 5;
}

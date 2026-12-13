<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $table = 'payments';

    protected $guarded = ['id'];

    /** Money recorded as received since a date and time. */
    public static function receivedBy(int $partyId, string $since): float
    {
        return (float) static::where('payee_party_id', $partyId)->where('paid_at', '>=', $since)->sum('amount');
    }
}

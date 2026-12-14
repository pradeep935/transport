<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Bid extends Model
{
    protected $table = 'bids';

    protected $guarded = ['id'];

    public function cargo()
    {
        return $this->belongsTo(Load::class, 'load_id');
    }

    public function bidder()
    {
        return $this->belongsTo(Party::class, 'bidder_party_id');
    }

    /** Every version of a bid is kept. */
    public function addRevision(int $userId): void
    {
        DB::table('bid_revisions')->insert(['bid_id' => $this->id, 'amount' => $this->amount, 'advance_amount' => $this->advance_amount, 'user_id' => $userId, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
    }

    public static function countsByStatus()
    {
        return static::selectRaw('bid_status_id, count(*) as total')->groupBy('bid_status_id')->pluck('total', 'bid_status_id');
    }
}

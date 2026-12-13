<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Party extends Model
{
    use SoftDeletes;

    protected $table = 'parties';

    protected $guarded = ['id'];

    public function organization()
    {
        return $this->hasOne(Organization::class);
    }

    public function driver()
    {
        return $this->hasOne(Driver::class);
    }

    public static function reviewList(int $statusId, string $search, bool $oldestFirst)
    {
        return static::where('account_status_id', $statusId)
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('display_name', 'like', '%'.addcslashes($search, '%_\\').'%')->orWhere('public_code', strtoupper($search))))
            ->orderBy('updated_at', $oldestFirst ? 'asc' : 'desc')
            ->paginate(25)->withQueryString();
    }

    public static function countsByStatus()
    {
        return static::selectRaw('account_status_id, count(*) as total')->groupBy('account_status_id')->pluck('total', 'account_status_id');
    }

    public static function referredCount(int $partyId): int
    {
        return static::where('referred_by_party_id', $partyId)->count();
    }
}

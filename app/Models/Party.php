<?php

namespace App\Models;

use App\Enums\AccountStatus;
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

    /** Accounts in one status, or all submitted ones when the status is 0. The name search matches the start of the name so it can use the index. */
    public static function reviewList(int $statusId, string $search, bool $oldestFirst, ?string $createdSince = null, int $typeId = 0, int $perPage = 25)
    {
        return static::when($statusId, fn ($q) => $q->where('account_status_id', $statusId), fn ($q) => $q->where('account_status_id', '!=', AccountStatus::Draft->value))
            ->when($typeId, fn ($q) => $q->where('party_type_id', $typeId))
            ->when($createdSince, fn ($q) => $q->where('created_at', '>=', $createdSince))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('display_name', 'like', addcslashes($search, '%_\\').'%')->orWhere('public_code', strtoupper($search))))
            ->orderBy('updated_at', $oldestFirst ? 'asc' : 'desc')
            ->paginate($perPage)->withQueryString();
    }

    public static function countsByStatus()
    {
        return static::selectRaw('account_status_id, count(*) as total')->groupBy('account_status_id')->pluck('total', 'account_status_id');
    }

    public static function referredCount(int $partyId): int
    {
        return static::where('referred_by_party_id', $partyId)->count();
    }

    public static function countsByType()
    {
        return static::selectRaw('party_type_id, count(*) as total')->groupBy('party_type_id')->pluck('total', 'party_type_id');
    }

    /** Registrations that were submitted, newest first. */
    public static function latestRegistered(int $count)
    {
        return static::where('account_status_id', '!=', AccountStatus::Draft->value)->latest('id')->limit($count)->get();
    }

    public static function countCreatedSince(string $since): int
    {
        return static::where('account_status_id', '!=', AccountStatus::Draft->value)->where('created_at', '>=', $since)->count();
    }
}

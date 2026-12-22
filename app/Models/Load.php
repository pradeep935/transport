<?php

namespace App\Models;

use App\Enums\BidStatus;
use App\Enums\LoadStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Load extends Model
{
    use SoftDeletes;

    protected $table = 'loads';

    protected $guarded = ['id'];

    public function poster()
    {
        return $this->belongsTo(Party::class, 'poster_party_id');
    }

    public function bids()
    {
        return $this->hasMany(Bid::class, 'load_id');
    }

    /** The trip that is running or finished; a cancelled one can be replaced. */
    public function trip()
    {
        return $this->hasOne(Trip::class, 'load_id')->latestOfMany();
    }

    /** Pickup and drop city IDs of the loads a party posted or bid on. */
    public static function routesOf(int $partyId)
    {
        return static::where('poster_party_id', $partyId)
            ->orWhereIn('id', Bid::where('bidder_party_id', $partyId)->select('load_id'))
            ->get(['pickup_city_id', 'drop_city_id']);
    }

    /** Open loads this carrier has neither bid on nor dismissed. */
    public static function openFor(int $partyId)
    {
        return static::latest('id')->where('load_status_id', LoadStatus::Open->value)
            ->where('poster_party_id', '!=', $partyId)
            ->whereDoesntHave('bids', fn ($q) => $q->where('bidder_party_id', $partyId))
            ->whereNotIn('id', DB::table('load_dismissals')->where('party_id', $partyId)->select('load_id'));
    }

    public static function postedBy(int $partyId): Builder
    {
        return static::latest('id')->where('poster_party_id', $partyId);
    }

    public static function bidOnBy(int $partyId): Builder
    {
        return static::latest('id')->whereHas('bids', fn ($q) => $q->where('bidder_party_id', $partyId));
    }

    /** Loads whose trip this carrier has. */
    public static function carriedBy(int $partyId): Builder
    {
        return static::latest('id')->whereHas('trip', fn ($q) => $q->where('carrier_party_id', $partyId));
    }

    /** Finished work reads by when it was delivered, not by when the load was posted. */
    private static function newestDelivered(Builder $query): Builder
    {
        return $query->reorder()->orderByDesc(Trip::select('delivered_at')->whereColumn('load_id', 'loads.id')->latest('id')->limit(1))->latest('id');
    }

    private static function inStatus(Builder $query, LoadStatus ...$statuses): Builder
    {
        return $query->whereIn('load_status_id', array_column($statuses, 'value'));
    }

    /** The tabs of the Loads screen: key => the loads behind it. */
    public static function loadTabs(int $partyId, bool $poster): array
    {
        if ($poster) {
            $open = fn () => self::inStatus(self::postedBy($partyId), LoadStatus::Draft, LoadStatus::Open);

            return [
                'posted' => $open(),
                'bids' => $open()->whereHas('bids', fn ($q) => $q->where('bid_status_id', BidStatus::Pending->value)),
                'accepted' => self::inStatus(self::postedBy($partyId), LoadStatus::Awarded, LoadStatus::InTrip),
                'completed' => self::newestDelivered(self::inStatus(self::postedBy($partyId), LoadStatus::Delivered)),
            ];
        }

        // Where my trips end; a load starting there saves an empty run back.
        $ends = self::inStatus(self::carriedBy($partyId), LoadStatus::Awarded, LoadStatus::InTrip, LoadStatus::Delivered)->reorder()->select('drop_city_id');

        return [
            'available' => self::openFor($partyId),
            'bids' => self::inStatus(static::latest('id'), LoadStatus::Open)
                ->whereHas('bids', fn ($q) => $q->where('bidder_party_id', $partyId)->where('bid_status_id', BidStatus::Pending->value)),
            'won' => self::inStatus(self::carriedBy($partyId), LoadStatus::Awarded, LoadStatus::InTrip),
            'completed' => self::newestDelivered(self::inStatus(self::carriedBy($partyId), LoadStatus::Delivered)),
            'return' => self::openFor($partyId)->whereIn('pickup_city_id', $ends),
        ];
    }

    /** The tabs of the Trips screen. */
    public static function tripTabs(int $partyId, bool $poster): array
    {
        $mine = fn () => $poster ? self::postedBy($partyId) : self::carriedBy($partyId);
        $cancelled = $poster ? self::postedBy($partyId) : self::bidOnBy($partyId)->where(fn ($q) => $q->whereDoesntHave('trip')
            ->orWhereHas('trip', fn ($t) => $t->where('carrier_party_id', $partyId)));

        return [
            'active' => self::inStatus($mine(), LoadStatus::InTrip),
            'upcoming' => self::inStatus($mine(), LoadStatus::Awarded),
            'completed' => self::newestDelivered(self::inStatus($mine(), LoadStatus::Delivered)),
            'cancelled' => self::inStatus($cancelled, LoadStatus::Cancelled, LoadStatus::Expired),
        ];
    }

    /** Loads with an invoice between this party and another, narrowed by a condition on the trip. */
    public static function invoiced(int $partyId, bool $poster, \Closure $trip): Builder
    {
        $query = ($poster ? self::postedBy($partyId) : self::carriedBy($partyId))->whereHas('trip', fn ($q) => $trip($q->whereHas('invoice')));

        return self::newestDelivered($query);
    }

    /** Only the loads that can raise an alert, so that a long history is not read on every screen. */
    public function scopeNeedingAttention(Builder $query, bool $poster): Builder
    {
        return $query->where(function (Builder $q) use ($poster) {
            $q->where(fn ($w) => $w->where('load_status_id', LoadStatus::InTrip->value)->whereDate('expected_delivery_date', '<', date('Y-m-d')))
                ->orWhere(fn ($w) => $w->where('load_status_id', LoadStatus::Delivered->value)->whereHas('trip', fn ($t) => $t->whereNull('pod_document_id')));

            if ($poster) {
                $q->orWhere(fn ($w) => $w->where('load_status_id', LoadStatus::Open->value)
                    ->whereDoesntHave('bids', fn ($b) => $b->where('bid_status_id', BidStatus::Pending->value)));
            }
        });
    }

    /** Distinct values of one column among these loads, for the filter lists. */
    public static function valuesOf(Builder $query, string $column)
    {
        return (clone $query)->reorder()->distinct()->pluck($column);
    }

    public function dismissFor(int $partyId): void
    {
        DB::table('load_dismissals')->insertOrIgnore(['load_id' => $this->id, 'party_id' => $partyId, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
    }

    public static function countsByStatus()
    {
        return static::selectRaw('load_status_id, count(*) as total')->groupBy('load_status_id')->pluck('total', 'load_status_id');
    }

    /** Loads posted in each month ("2026-12" => 4). */
    public static function postedPerMonth(string $since)
    {
        return static::where('created_at', '>=', $since)->selectRaw('substr(created_at, 1, 7) as month, count(*) as total')->groupBy('month')->pluck('total', 'month');
    }

    public static function latestPosted(int $count)
    {
        return static::with('poster')->latest('id')->limit($count)->get();
    }

    /** Every load on the platform, narrowed by the admin's filters. */
    public static function adminList(int $statusId, string $search, ?string $month, bool $pendingBids, int $truckTypeId = 0, int $perPage = 25)
    {
        $like = '%'.addcslashes($search, '%_\\').'%';

        return static::with('poster')->withCount('bids')->latest('id')
            ->when($statusId, fn ($q) => $q->where('load_status_id', $statusId))
            ->when($truckTypeId, fn ($q) => $q->where('vehicle_type_id', $truckTypeId))
            ->when($month, fn ($q) => $q->where('created_at', '>=', "$month-01 00:00:00")->where('created_at', '<', date('Y-m-01 00:00:00', strtotime("$month-01 +1 month"))))
            ->when($pendingBids, fn ($q) => $q->whereHas('bids', fn ($b) => $b->where('bid_status_id', BidStatus::Pending->value)))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('load_code', 'like', $like)->orWhereHas('poster', fn ($p) => $p->where('display_name', 'like', $like))))
            ->paginate($perPage)->withQueryString();
    }

    /** Staff withdraws a load nobody has been given yet; waiting bids are closed with it. */
    public function cancelByStaff(): bool
    {
        return DB::transaction(function () {
            $status = static::whereKey($this->id)->lockForUpdate()->value('load_status_id');

            if (! in_array($status, [LoadStatus::Draft->value, LoadStatus::Open->value], true)) {
                return false;
            }

            $this->bids()->where('bid_status_id', BidStatus::Pending->value)->update(['bid_status_id' => BidStatus::Rejected->value]);

            return $this->update(['load_status_id' => LoadStatus::Cancelled->value]);
        });
    }

    /** The pickup and drop pairs posted most often. */
    public static function topRoutes(int $count)
    {
        return static::selectRaw('pickup_city_id, drop_city_id, count(*) as total')->groupBy('pickup_city_id', 'drop_city_id')
            ->orderByDesc('total')->orderBy('pickup_city_id')->limit($count)->get();
    }
}

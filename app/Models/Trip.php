<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\TripStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Trip extends Model
{
    protected $table = 'trips';

    protected $guarded = ['id'];

    public function cargo()
    {
        return $this->belongsTo(Load::class, 'load_id');
    }

    public function carrier()
    {
        return $this->belongsTo(Party::class, 'carrier_party_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class)->withTrashed();
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class)->withTrashed();
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /** Narrow to one payment state of the invoice: "Paid", "Pending", "Partially Paid" or "Overdue". */
    public function scopeInPayState($query, string $state)
    {
        $paid = '(select coalesce(sum(amount), 0) from payments where payments.trip_id = trips.id and payment_status_id = '.PaymentStatus::Success->value.')';

        if ($state === 'Paid') {
            return $query->whereRaw("$paid >= trips.agreed_amount");
        }

        $query->whereRaw("$paid < trips.agreed_amount");

        if ($state === 'Overdue') {
            return $query->whereHas('invoice', fn ($q) => $q->whereDate('due_date', '<', date('Y-m-d')));
        }

        return $query->whereHas('invoice', fn ($q) => $q->whereDate('due_date', '>=', date('Y-m-d')))
            ->whereRaw($paid.($state === 'Partially Paid' ? ' > 0' : ' = 0'));
    }

    public function addHistory(int $userId): void
    {
        DB::table('trip_status_history')->insert(['trip_id' => $this->id, 'trip_status_id' => $this->trip_status_id, 'user_id' => $userId, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
    }

    /** "vehicle_id" or "driver_id" values taken by unfinished trips. */
    public static function busyIds(string $column)
    {
        return static::whereNotNull($column)
            ->whereNotIn('trip_status_id', [TripStatus::Delivered->value, TripStatus::Closed->value, TripStatus::Cancelled->value])
            ->pluck($column);
    }

    public function addExpense(int $typeId, float $amount, ?float $litres): void
    {
        DB::table('trip_expenses')->insert(['trip_id' => $this->id, 'expense_type_id' => $typeId, 'amount' => $amount, 'litres' => $litres, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
    }

    public static function fuelLitres($tripIds): float
    {
        return (float) DB::table('trip_expenses')->whereIn('trip_id', $tripIds)->sum('litres');
    }

    public static function expensesTotal($tripIds): float
    {
        return (float) DB::table('trip_expenses')->whereIn('trip_id', $tripIds)->sum('amount');
    }

    public static function countsByStatus()
    {
        return static::selectRaw('trip_status_id, count(*) as total')->groupBy('trip_status_id')->pluck('total', 'trip_status_id');
    }

    /** Trips delivered in each month ("2026-12" => 4). */
    public static function deliveredPerMonth(string $since)
    {
        return static::where('delivered_at', '>=', $since)->selectRaw('substr(delivered_at, 1, 7) as month, count(*) as total')->groupBy('month')->pluck('total', 'month');
    }

    /** Freight agreed on every trip that was not cancelled. */
    public static function agreedTotal(): float
    {
        return (float) static::where('trip_status_id', '!=', TripStatus::Cancelled->value)->sum('agreed_amount');
    }

    /** Every trip with what has been received for it. $state: "running", "completed", "cancelled" or "due". */
    public static function adminList(string $state, string $search, int $perPage = 25)
    {
        $like = '%'.addcslashes($search, '%_\\').'%';
        $done = [TripStatus::Delivered->value, TripStatus::Closed->value];
        $paid = '(select coalesce(sum(amount), 0) from payments where payments.trip_id = trips.id and payment_status_id = '.PaymentStatus::Success->value.')';

        return static::with(['cargo', 'carrier', 'vehicle', 'driver'])->latest('id')
            ->withSum(['payments as received' => fn ($q) => $q->where('payment_status_id', PaymentStatus::Success->value)], 'amount')
            ->when($state === 'running', fn ($q) => $q->whereNotIn('trip_status_id', [...$done, TripStatus::Cancelled->value]))
            ->when($state === 'completed', fn ($q) => $q->whereIn('trip_status_id', $done))
            ->when($state === 'cancelled', fn ($q) => $q->where('trip_status_id', TripStatus::Cancelled->value))
            ->when($state === 'due', fn ($q) => $q->where('trip_status_id', '!=', TripStatus::Cancelled->value)->whereRaw("$paid < trips.agreed_amount"))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->whereHas('cargo', fn ($l) => $l->where('load_code', 'like', $like))->orWhereHas('carrier', fn ($c) => $c->where('display_name', 'like', $like))))
            ->paginate($perPage)->withQueryString();
    }

    /** Freight agreed in each month ("2026-12" => 125000.0), without cancelled trips. */
    public static function freightPerMonth(string $since)
    {
        return static::where('trip_status_id', '!=', TripStatus::Cancelled->value)->where('created_at', '>=', $since)
            ->selectRaw('substr(created_at, 1, 7) as month, sum(agreed_amount) as total')->groupBy('month')->pluck('total', 'month');
    }

    /** Carriers with the most freight, with their trip count. */
    public static function topCarriers(int $count)
    {
        return static::join('parties', 'parties.id', '=', 'trips.carrier_party_id')
            ->where('trip_status_id', '!=', TripStatus::Cancelled->value)
            ->groupBy('parties.id', 'parties.display_name')
            ->selectRaw('parties.id as party_id, parties.display_name, count(*) as trips_count, sum(agreed_amount) as freight')
            ->orderByDesc('freight')->limit($count)->get();
    }

    /** [delivered on or before the promised date, all delivered]. */
    public static function punctuality(): array
    {
        $delivered = static::join('loads', 'loads.id', '=', 'trips.load_id')->whereNotNull('delivered_at');

        return [(clone $delivered)->whereRaw('date(delivered_at) <= loads.expected_delivery_date')->count(), $delivered->count()];
    }

    public static function countNotCancelled(): int
    {
        return static::where('trip_status_id', '!=', TripStatus::Cancelled->value)->count();
    }
}

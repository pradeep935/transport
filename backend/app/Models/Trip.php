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
}

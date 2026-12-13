<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TruckAvailability extends Model
{
    protected $guarded = ['id'];

    /** A new post replaces the vehicle's earlier one. */
    public static function post(array $values): void
    {
        static::where('vehicle_id', $values['vehicle_id'])->whereNull('closed_at')->update(['closed_at' => date('Y-m-d H:i:s')]);
        static::create($values);
    }

    /** Open posts; only one party's when an ID is given. */
    public static function openList(?int $partyId): array
    {
        return static::join('vehicles as v', 'v.id', '=', 'truck_availabilities.vehicle_id')->join('parties as p', 'p.id', '=', 'truck_availabilities.party_id')
            ->join('cities as f', 'f.id', '=', 'truck_availabilities.from_city_id')->leftJoin('cities as t', 't.id', '=', 'truck_availabilities.to_city_id')
            ->whereNull('truck_availabilities.closed_at')
            ->when($partyId, fn ($q) => $q->where('truck_availabilities.party_id', $partyId))
            ->latest('truck_availabilities.id')->limit(50)
            ->toBase()
            ->get(['v.registration_number as vehicle', 'p.display_name as by', 'f.name as from', 't.name as to', 'truck_availabilities.available_from as date'])->all();
    }
}

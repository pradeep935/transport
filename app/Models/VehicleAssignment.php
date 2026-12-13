<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Which driver has which vehicle. Old rows are the history. */
class VehicleAssignment extends Model
{
    protected $guarded = ['id', 'current_vehicle', 'current_driver'];

    /** Give the driver this vehicle, ending what either of them held before. */
    public static function assign(int $vehicleId, int $driverId, int $userId): void
    {
        static::whereNull('removed_at')->where(fn ($q) => $q->where('vehicle_id', $vehicleId)->orWhere('driver_id', $driverId))
            ->update(['removed_at' => date('Y-m-d H:i:s')]);

        static::create(['vehicle_id' => $vehicleId, 'driver_id' => $driverId, 'assigned_by_user_id' => $userId, 'assigned_at' => date('Y-m-d H:i:s')]);
    }

    /** End the open assignment of a driver for one owner's vehicle. */
    public static function release(int $driverId, int $partyId): void
    {
        static::whereNull('removed_at')->where('driver_id', $driverId)
            ->whereIn('vehicle_id', Vehicle::where('owner_party_id', $partyId)->select('id'))
            ->update(['removed_at' => date('Y-m-d H:i:s')]);
    }

    /** The vehicle a driver holds now. */
    public static function vehicleOf(int $driverId): ?Vehicle
    {
        $id = static::whereNull('removed_at')->where('driver_id', $driverId)->value('vehicle_id');

        return $id ? Vehicle::find($id) : null;
    }

    /** Newest first, for one owner's vehicles. */
    public static function historyOf(int $partyId)
    {
        return static::join('vehicles as v', 'v.id', '=', 'vehicle_assignments.vehicle_id')->join('drivers as d', 'd.id', '=', 'vehicle_assignments.driver_id')
            ->where('v.owner_party_id', $partyId)->orderByDesc('vehicle_assignments.id')->limit(100)
            ->toBase()
            ->get(['vehicle_assignments.id', 'vehicle_assignments.driver_id', 'v.registration_number', 'd.first_name', 'd.last_name', 'vehicle_assignments.assigned_at', 'vehicle_assignments.removed_at', 'vehicle_assignments.assigned_by_user_id']);
    }
}

<?php

namespace App\Models;

use App\Enums\AccountStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Vehicle extends Model
{
    use SoftDeletes;

    protected $table = 'vehicles';

    protected $guarded = ['id'];

    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    public function setCargo(array $cargoTypeIds): void
    {
        DB::table('vehicle_cargo_types')->where('vehicle_id', $this->id)->delete();

        foreach ($cargoTypeIds as $id) {
            DB::table('vehicle_cargo_types')->insert(['vehicle_id' => $this->id, 'cargo_type_id' => $id, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
        }
    }

    public function addPermitStates(array $stateIds): void
    {
        foreach ($stateIds as $id) {
            DB::table('vehicle_permit_states')->insert(['vehicle_id' => $this->id, 'state_id' => $id, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
        }
    }

    public function cargoNames(): string
    {
        return DB::table('vehicle_cargo_types')->where('vehicle_id', $this->id)->pluck('cargo_type_id')
            ->map(fn ($id) => Master::name('cargo_types', $id))->join(', ');
    }

    public static function registeredByOther(string $number, int $partyId): bool
    {
        return static::withTrashed()->where('registration_number', $number)->where('owner_party_id', '!=', $partyId)->exists();
    }

    /** Vehicles waiting on their own: their owner is already approved. */
    public static function pendingApproval()
    {
        return static::where('account_status_id', AccountStatus::PendingReview->value)
            ->whereIn('owner_party_id', Party::where('account_status_id', AccountStatus::Approved->value)->select('id'));
    }
}

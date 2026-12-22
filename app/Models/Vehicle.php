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

    public static function countsByWorkStatus()
    {
        return static::selectRaw('vehicle_status_id, count(*) as total')->groupBy('vehicle_status_id')->pluck('total', 'vehicle_status_id');
    }

    public function owner()
    {
        return $this->belongsTo(Party::class, 'owner_party_id');
    }

    /** Every truck on the platform, narrowed by the admin's filters. */
    public static function adminList(int $workStatusId, int $approvalId, string $search, int $typeId = 0, int $perPage = 25)
    {
        $like = '%'.addcslashes($search, '%_\\').'%';

        return static::with('owner')->latest('id')
            ->when($workStatusId, fn ($q) => $q->where('vehicle_status_id', $workStatusId))
            ->when($typeId, fn ($q) => $q->where('vehicle_type_id', $typeId))
            ->when($approvalId, fn ($q) => $q->where('account_status_id', $approvalId))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('registration_number', 'like', $like)->orWhereHas('owner', fn ($o) => $o->where('display_name', 'like', $like))))
            ->paginate($perPage)->withQueryString();
    }

    /** Put a rejected vehicle back in the review queue. */
    public static function reopen(int $vehicleId): void
    {
        static::whereKey($vehicleId)->where('account_status_id', AccountStatus::Rejected->value)
            ->update(['account_status_id' => AccountStatus::PendingReview->value]);
    }
}

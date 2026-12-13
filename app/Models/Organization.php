<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Organization extends Model
{
    protected $table = 'organizations';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['pan' => 'encrypted'];
    }

    public function party()
    {
        return $this->belongsTo(Party::class);
    }

    public function setAddress(int $typeId, string $line, int $cityId, string $pincode): void
    {
        DB::table('organization_addresses')->updateOrInsert(
            ['organization_id' => $this->id, 'address_type_id' => $typeId],
            ['line' => $line, 'city_id' => $cityId, 'pincode' => $pincode, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')],
        );
    }

    public function removeAddress(int $typeId): void
    {
        DB::table('organization_addresses')->where('organization_id', $this->id)->where('address_type_id', $typeId)->delete();
    }

    /** Addresses with their city and state names, registered first. */
    public function addresses()
    {
        return DB::table('organization_addresses as a')->join('cities as c', 'c.id', '=', 'a.city_id')->join('states as s', 's.id', '=', 'c.state_id')
            ->where('a.organization_id', $this->id)->orderBy('a.address_type_id')
            ->get(['a.address_type_id', 'a.line', 'a.pincode', 'c.name as city', 's.name as state']);
    }

    /** Is this PAN hash, GSTIN or CIN already used by a different company? */
    public static function usedByOther(string $column, string $value, int $ownId): bool
    {
        return static::where('id', '!=', $ownId)->where($column, $value)->exists();
    }
}

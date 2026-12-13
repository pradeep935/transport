<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class OrganizationMember extends Model
{
    protected $table = 'organization_members';

    protected $guarded = ['id'];

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public static function companyNameOf(?int $userId): ?string
    {
        return static::join('organizations as o', 'o.id', '=', 'organization_members.organization_id')->join('parties as p', 'p.id', '=', 'o.party_id')
            ->where('organization_members.user_id', $userId)->value('p.display_name');
    }

    public static function setPrimaryStatus(int $partyId, int $statusId): void
    {
        static::whereIn('organization_id', Organization::where('party_id', $partyId)->select('id'))
            ->where('is_primary', true)->update(['account_status_id' => $statusId]);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** The member's own list of screens if one was set, otherwise what the role allows. */
    public function permissionCodes(): array
    {
        $own = DB::table('member_permissions')->where('organization_member_id', $this->id)->pluck('permission_id');

        return DB::table('permissions')
            ->whereIn('id', $own->isNotEmpty() ? $own : DB::table('role_permissions')->where('role_id', $this->role_id)->pluck('permission_id'))
            ->pluck('code')->all();
    }

    /** Replace the member's own list; an empty list goes back to the role's defaults. */
    public function setPermissions(array $codes): void
    {
        DB::table('member_permissions')->where('organization_member_id', $this->id)->delete();

        foreach (DB::table('permissions')->whereIn('code', $codes)->pluck('id') as $id) {
            DB::table('member_permissions')->insert(['organization_member_id' => $this->id, 'permission_id' => $id, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
        }
    }

    public function hasOwnPermissions(): bool
    {
        return DB::table('member_permissions')->where('organization_member_id', $this->id)->exists();
    }

    /** Everything an owner driver may do with their own business. */
    public static function ownerDriverPermissions(): array
    {
        return DB::table('permissions')->where('code', '!=', 'representatives')->pluck('code')->all();
    }
}

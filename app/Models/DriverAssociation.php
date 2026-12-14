<?php

namespace App\Models;

use App\Enums\AssociationStatus;
use Illuminate\Database\Eloquent\Model;

class DriverAssociation extends Model
{
    protected $guarded = ['id'];

    /** Organization of an open (pending or approved) link is unique per driver. */
    private const OPEN = [AssociationStatus::Pending, AssociationStatus::Approved];

    private static function open(int $driverId)
    {
        return static::where('driver_id', $driverId)->whereIn('association_status_id', array_column(self::OPEN, 'value'));
    }

    /** Approve a driver for an organization, turning a waiting request into an approved one. */
    public static function approve(int $driverId, int $organizationId, int $memberId): void
    {
        $values = ['association_status_id' => AssociationStatus::Approved->value, 'decided_at' => date('Y-m-d H:i:s'), 'decided_by_member_id' => $memberId];
        $open = self::open($driverId)->where('organization_id', $organizationId);

        $open->exists()
            ? $open->update($values)
            : static::create($values + ['driver_id' => $driverId, 'organization_id' => $organizationId, 'requested_at' => date('Y-m-d H:i:s')]);
    }

    /** A driver asks a transporter; choosing a different one withdraws the earlier request. */
    public static function request(int $driverId, int $organizationId): void
    {
        self::open($driverId)->where('organization_id', '!=', $organizationId)
            ->update(['association_status_id' => AssociationStatus::Withdrawn->value]);

        if (! self::open($driverId)->where('organization_id', $organizationId)->exists()) {
            static::create([
                'driver_id' => $driverId, 'organization_id' => $organizationId,
                'association_status_id' => AssociationStatus::Pending->value, 'requested_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    /** Answer a waiting request of this organization; false if there is none with this ID. */
    public static function decide(int $id, ?int $organizationId, bool $accept, int $memberId): bool
    {
        return (bool) static::where('id', $id)->where('organization_id', $organizationId)
            ->where('association_status_id', AssociationStatus::Pending->value)
            ->update([
                'association_status_id' => ($accept ? AssociationStatus::Approved : AssociationStatus::Rejected)->value,
                'decided_at' => date('Y-m-d H:i:s'), 'decided_by_member_id' => $memberId,
            ]);
    }

    public static function latestFor(int $driverId): ?self
    {
        return static::where('driver_id', $driverId)->latest('id')->first();
    }

    /** Request IDs of an organization keyed by driver ID. */
    public static function ofOrganization(?int $organizationId, AssociationStatus $status)
    {
        return static::where('organization_id', $organizationId)->where('association_status_id', $status->value)->pluck('id', 'driver_id');
    }

    public static function approvedDriverIds(int $organizationId)
    {
        return static::where('organization_id', $organizationId)->where('association_status_id', AssociationStatus::Approved->value)->select('driver_id');
    }

    /** The transporter each of these drivers is approved for, keyed by driver ID. */
    public static function companiesOf($driverIds)
    {
        return static::join('organizations as o', 'o.id', '=', 'driver_associations.organization_id')
            ->join('parties as p', 'p.id', '=', 'o.party_id')
            ->where('association_status_id', AssociationStatus::Approved->value)->whereIn('driver_id', $driverIds)
            ->get(['driver_id', 'p.id as party_id', 'p.display_name'])->keyBy('driver_id');
    }
}

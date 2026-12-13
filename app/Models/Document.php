<?php

namespace App\Models;

use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Document extends Model
{
    use SoftDeletes;

    protected $table = 'documents';

    protected $guarded = ['id'];

    public static function typeId(string $code): int
    {
        return Master::idByCode('document_types', $code);
    }

    /** Papers of a party's vehicles, with the type code. */
    public static function ofVehiclesOwnedBy(int $partyId)
    {
        return static::join('document_types', 'document_types.id', '=', 'documents.document_type_id')
            ->whereIn('vehicle_id', Vehicle::where('owner_party_id', $partyId)->select('id'))
            ->toBase()->whereNull('documents.deleted_at')
            ->orderByDesc('documents.id')
            ->get(['documents.id', 'vehicle_id', 'document_types.code', 'documents.valid_upto']);
    }

    /** For the reviewer: documents (not trip papers) matching one column, with the type name. */
    public static function forReview(string $column, int $id)
    {
        return static::join('document_types as t', 't.id', '=', 'documents.document_type_id')
            ->where("documents.$column", $id)->whereNull('documents.trip_id')->orderBy('documents.id')
            ->get(['documents.id', 't.name', 'documents.original_name', 'documents.number', 'documents.valid_upto', 'documents.verification_status_id', 'documents.version']);
    }

    /** Mark the files a reviewer did not accept. */
    public static function reject(int $partyId, array $ids, ?string $reason, ?int $adminId): void
    {
        static::where('party_id', $partyId)->whereNull('trip_id')->whereIn('id', $ids)->update(self::reviewed(VerificationStatus::Rejected, $adminId) + ['rejection_reason' => $reason]);
    }

    public static function verifyAllOfParty(int $partyId, ?int $adminId): void
    {
        static::where('party_id', $partyId)->whereNull('trip_id')->update(self::reviewed(VerificationStatus::Verified, $adminId));
    }

    public static function judgeVehiclePapers(int $vehicleId, bool $approve, ?string $remarks, int $adminId): void
    {
        static::where('vehicle_id', $vehicleId)->whereNull('trip_id')->update(
            self::reviewed($approve ? VerificationStatus::Verified : VerificationStatus::Rejected, $adminId) + ['rejection_reason' => $approve ? null : $remarks],
        );
    }

    /** Every paper of the company and its vehicles (not trip papers or people's ID proofs), old versions included. */
    public static function ofCompany(int $partyId)
    {
        return static::withTrashed()->join('document_types as t', 't.id', '=', 'documents.document_type_id')
            ->leftJoin('vehicles as v', 'v.id', '=', 'documents.vehicle_id')
            ->where('documents.party_id', $partyId)->whereNull('documents.trip_id')->whereNull('documents.user_id')
            ->orderByDesc('documents.id')->toBase()
            ->get(['documents.id', 'documents.document_type_id', 'documents.vehicle_id', 't.name', 't.applies_to', 'v.registration_number', 'documents.original_name', 'documents.version', 'documents.valid_upto', 'documents.verification_status_id', 'documents.deleted_at', 'documents.created_at', 'documents.rejection_reason']);
    }

    /** The next version number for this kind of paper on this company or vehicle; older ones are retired. */
    public static function replace(int $partyId, int $typeId, ?int $vehicleId): int
    {
        $same = static::withTrashed()->where('party_id', $partyId)->where('document_type_id', $typeId)->where('vehicle_id', $vehicleId)->whereNull('trip_id')->whereNull('user_id');
        $version = (int) (clone $same)->max('version') + 1;
        (clone $same)->whereNull('deleted_at')->update(['deleted_at' => date('Y-m-d H:i:s')]);

        return $version;
    }

    /** Types of paper that apply to a company or to a vehicle. */
    public static function types(string $appliesTo)
    {
        return DB::table('document_types')->where('applies_to', $appliesTo)->where('is_active', true)->orderBy('sort_order')->get(['id', 'code', 'name', 'has_expiry', 'is_mandatory']);
    }

    private static function reviewed(VerificationStatus $status, ?int $adminId): array
    {
        return ['verification_status_id' => $status->value, 'reviewed_at' => date('Y-m-d H:i:s'), 'reviewed_by_admin_id' => $adminId];
    }
}

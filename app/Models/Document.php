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
            ->get(['documents.id', 't.name', 'documents.original_name', 'documents.number', 'documents.valid_upto', 'documents.verification_status_id', 'documents.version', 'documents.rejection_reason']);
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

    /** Current papers that were actually submitted; files of an unfinished sign-up are left out. */
    private static function submitted()
    {
        return static::whereNull('documents.trip_id')->where(fn ($q) => $q->whereNotNull('documents.party_id')
            ->orWhere('documents.verification_status_id', '!=', VerificationStatus::Pending->value));
    }

    private const WAITING = [VerificationStatus::Pending, VerificationStatus::UnderReview];

    /** $state: "waiting", "verified", "rejected", "expired" or "all". */
    public static function adminList(string $state, string $search, int $partyTypeId = 0, int $documentTypeId = 0, int $perPage = 25)
    {
        $like = '%'.addcslashes($search, '%_\\').'%';

        return self::submitted()->join('document_types as t', 't.id', '=', 'documents.document_type_id')
            ->leftJoin('parties as p', 'p.id', '=', 'documents.party_id')
            ->leftJoin('drivers as d', fn ($j) => $j->on('d.user_id', '=', 'documents.user_id')->whereNull('d.deleted_at'))
            ->leftJoin('vehicles as v', 'v.id', '=', 'documents.vehicle_id')
            ->leftJoin('parties as vo', 'vo.id', '=', 'v.owner_party_id')
            ->when($partyTypeId, fn ($q) => $q->whereRaw('coalesce(p.party_type_id, vo.party_type_id) = ?', [$partyTypeId]))
            ->when($documentTypeId, fn ($q) => $q->where('documents.document_type_id', $documentTypeId))
            ->when($state === 'waiting', fn ($q) => $q->whereIn('documents.verification_status_id', array_column(self::WAITING, 'value')))
            ->when($state === 'verified', fn ($q) => $q->where('documents.verification_status_id', VerificationStatus::Verified->value))
            ->when($state === 'rejected', fn ($q) => $q->where('documents.verification_status_id', VerificationStatus::Rejected->value))
            ->when($state === 'expired', fn ($q) => $q->where('documents.valid_upto', '<', date('Y-m-d')))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('p.display_name', 'like', $like)->orWhere('d.first_name', 'like', $like)
                ->orWhere('d.last_name', 'like', $like)->orWhere('v.registration_number', 'like', $like)->orWhere('t.name', 'like', $like)->orWhere('vo.display_name', 'like', $like)->orWhere('p.public_code', strtoupper($search))))
            ->select(['documents.id', 't.name', 'documents.original_name', 'documents.number', 'documents.valid_upto', 'documents.verification_status_id',
                'documents.version', 'documents.rejection_reason', 'documents.party_id', 'p.display_name', 'p.party_type_id', 'p.public_code', 'vo.display_name as vehicle_owner', 'vo.party_type_id as vehicle_owner_type', 'vo.public_code as vehicle_owner_code', 'v.owner_party_id', 'd.id as driver_id', 'd.first_name', 'd.last_name', 'v.registration_number'])
            ->orderByDesc('documents.id')->paginate($perPage)->withQueryString();
    }

    public static function waitingCount(): int
    {
        return self::submitted()->whereIn('verification_status_id', array_column(self::WAITING, 'value'))->count();
    }

    public function judge(bool $verify, ?string $reason, int $adminId): void
    {
        $status = $verify ? VerificationStatus::Verified : VerificationStatus::Rejected;
        $this->update(self::reviewed($status, $adminId) + ['rejection_reason' => $verify ? null : $reason]);
    }

    /** $column is "party_id", "vehicle_id" or "user_id". */
    public static function hasRejected(string $column, int $id): bool
    {
        return static::where($column, $id)->whereNull('trip_id')->where('verification_status_id', VerificationStatus::Rejected->value)->exists();
    }

    /** A company driver's papers belong to the person, not to an account. */
    public static function verifyAllOfUser(int $userId, int $adminId): void
    {
        static::where('user_id', $userId)->whereNull('trip_id')->update(self::reviewed(VerificationStatus::Verified, $adminId));
    }

    /** The current papers of a driver: an owner driver's account holds theirs and the truck's. */
    public static function ofDriver(Driver $driver)
    {
        [$column, $id] = $driver->party_id ? ['documents.party_id', $driver->party_id] : ['documents.user_id', $driver->user_id];

        return self::submitted()->join('document_types as t', 't.id', '=', 'documents.document_type_id')
            ->leftJoin('vehicles as v', 'v.id', '=', 'documents.vehicle_id')
            ->where($column, $id)->orderBy('documents.id')
            ->get(['documents.*', 't.name', 't.has_expiry', 'v.registration_number']);
    }

    public function belongsToDriver(Driver $driver): bool
    {
        return $this->trip_id === null && ($driver->party_id ? $this->party_id === $driver->party_id : $this->user_id === $driver->user_id);
    }

    public function needsNewCopy(): bool
    {
        return $this->verification_status_id === VerificationStatus::Rejected->value
            || ($this->valid_upto !== null && $this->valid_upto < date('Y-m-d'));
    }

    public function sendForReview(): void
    {
        $this->update(['verification_status_id' => VerificationStatus::UnderReview->value]);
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

<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Models\ApprovalRequest;
use App\Models\Document;
use App\Models\Driver;
use App\Models\DriverLicence;
use App\Models\OrganizationMember;
use App\Models\Party;
use App\Models\Vehicle;
use App\Models\Verification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Wheeltrack's decisions on accounts and vehicles. */
final class AccountReview
{
    /** Which decisions are possible from where an account stands. */
    public static function allowed(AccountStatus $from): array
    {
        return match ($from) {
            AccountStatus::PendingReview => [AccountStatus::Approved, AccountStatus::InfoRequired, AccountStatus::Rejected],
            AccountStatus::Approved => [AccountStatus::Suspended],
            AccountStatus::Suspended => [AccountStatus::Approved],
            default => [],
        };
    }

    /** $rejectedDocuments: IDs the applicant has to upload again. */
    public static function decide(Party $party, AccountStatus $status, ?string $remarks = null, ?int $adminId = null, array $rejectedDocuments = []): void
    {
        DB::transaction(function () use ($party, $status, $remarks, $adminId, $rejectedDocuments) {
            // Locked so that two reviewers cannot both decide.
            $party = Party::lockForUpdate()->findOrFail($party->id);
            $from = AccountStatus::from($party->account_status_id);

            if (! in_array($status, self::allowed($from), true)) {
                throw ValidationException::withMessages(['decision' => 'This account has already been decided. Reload the page.']);
            }

            if ($from === AccountStatus::PendingReview && $status === AccountStatus::Approved) {
                self::nothingRefused(Document::hasRejected('party_id', $party->id)
                    || Verification::hasFailed('party_id', $party->id)
                    || ($party->driver && Verification::hasFailed('user_id', $party->driver->user_id)));
            }

            // Suspending and restoring change only who may act; papers are judged during review.
            $review = $from === AccountStatus::PendingReview;
            $approved = $status === AccountStatus::Approved;
            $party->update(['account_status_id' => $status->value, 'approved_at' => $approved ? ($party->approved_at ?? date('Y-m-d H:i:s')) : $party->approved_at]);

            OrganizationMember::setPrimaryStatus($party->id, $status->value);
            Driver::where('party_id', $party->id)->update(['account_status_id' => $status->value]);

            if ($review) {
                Vehicle::where('owner_party_id', $party->id)->where('account_status_id', AccountStatus::PendingReview->value)->update(['account_status_id' => $status->value]);
                self::judgePapers($party, $approved, $remarks, $adminId, $rejectedDocuments);
            }

            ApprovalRequest::latestFor($party->id)?->decide($from->value, $status->value, $remarks, $adminId);
        });
    }

    private static function judgePapers(Party $party, bool $approved, ?string $remarks, ?int $adminId, array $rejected): void
    {
        if (! $approved) {
            Document::reject($party->id, $rejected, $remarks, $adminId);

            return;
        }

        Document::verifyAllOfParty($party->id, $adminId);
        Verification::markVerified('party_id', $party->id);

        if ($driver = $party->driver) {
            DriverLicence::markVerified($driver->id);
            Verification::markVerified('user_id', $driver->user_id);
        }
    }

    /** A vehicle added by an already approved account. */
    public static function decideVehicle(Vehicle $vehicle, bool $approve, ?string $remarks, int $adminId): void
    {
        DB::transaction(function () use ($vehicle, $approve, $remarks, $adminId) {
            $vehicle = Vehicle::lockForUpdate()->findOrFail($vehicle->id);

            if ($vehicle->account_status_id !== AccountStatus::PendingReview->value) {
                throw ValidationException::withMessages(['decision' => 'This vehicle has already been decided. Reload the page.']);
            }

            if ($approve) {
                self::nothingRefused(Document::hasRejected('vehicle_id', $vehicle->id));
            }

            $vehicle->update(['account_status_id' => ($approve ? AccountStatus::Approved : AccountStatus::Rejected)->value]);
            Document::judgeVehiclePapers($vehicle->id, $approve, $remarks, $adminId);
        });
    }

    /** Which decisions are possible for a driver employed by a transporter. */
    public static function allowedForDriver(AccountStatus $from): array
    {
        return match ($from) {
            AccountStatus::PendingReview => [AccountStatus::Approved, AccountStatus::Rejected],
            AccountStatus::Approved => [AccountStatus::Suspended],
            AccountStatus::Suspended, AccountStatus::Rejected => [AccountStatus::Approved],
            default => [],
        };
    }

    /** A company driver has no account of their own; Wheeltrack activates the person. */
    public static function decideDriver(Driver $driver, AccountStatus $status, int $adminId): void
    {
        DB::transaction(function () use ($driver, $status, $adminId) {
            $driver = Driver::lockForUpdate()->findOrFail($driver->id);
            $from = AccountStatus::from($driver->account_status_id);

            if (! in_array($status, self::allowedForDriver($from), true)) {
                throw ValidationException::withMessages(['decision' => 'This driver has already been decided. Reload the page.']);
            }

            if ($status === AccountStatus::Approved && $from !== AccountStatus::Suspended) {
                self::nothingRefused(Document::hasRejected('user_id', $driver->user_id) || Verification::hasFailed('user_id', $driver->user_id));
                Document::verifyAllOfUser($driver->user_id, $adminId);
                Verification::markVerified('user_id', $driver->user_id);
                DriverLicence::markVerified($driver->id);
            }

            $driver->update(['account_status_id' => $status->value]);
        });
    }

    /** Activating must not quietly pass something a reviewer has already refused. */
    private static function nothingRefused(bool $refused): void
    {
        if ($refused) {
            throw ValidationException::withMessages(['decision' => 'A document or KYC check is rejected. Verify it first, or ask the applicant to send it again.']);
        }
    }
}

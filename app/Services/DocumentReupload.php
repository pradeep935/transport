<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Models\Document;
use App\Models\Driver;
use App\Models\DriverLicence;
use App\Models\Master;
use App\Models\OnboardingDraft;
use App\Models\Vehicle;
use App\Models\Verification;
use App\Support\Files;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/** A driver sends a fresh copy of a rejected or expired paper; it goes back to Wheeltrack for review. */
final class DocumentReupload
{
    public function replace(Driver $driver, Document $old, UploadedFile $file, ?string $validUpto): void
    {
        DB::transaction(function () use ($driver, $old, $file, $validUpto) {
            $code = Master::code('document_types', $old->document_type_id);
            $new = Files::store($file, $code, $driver->user_id, $old->only('party_id', 'user_id', 'vehicle_id', 'number', 'valid_from') + [
                'valid_upto' => $validUpto ?? $old->valid_upto, 'version' => $old->version + 1,
            ]);
            $new->sendForReview();
            $old->delete();

            // A later change to the registration form must point at the new file.
            OnboardingDraft::replaceDocument($driver->user_id, $old->id, $new->id);

            match ($code) {
                'profile_photo' => $driver->update(['photo_document_id' => $new->id]),
                'driving_licence' => $this->licence($driver, $validUpto),
                default => null,
            };

            // What was refused because of this paper can be decided again.
            if ($new->vehicle_id) {
                Vehicle::reopen($new->vehicle_id);
            }

            if (! $driver->party_id && $driver->account_status_id === AccountStatus::Rejected->value) {
                $driver->update(['account_status_id' => AccountStatus::PendingReview->value]);
            }
        });
    }

    private function licence(Driver $driver, ?string $validUpto): void
    {
        DriverLicence::recheck($driver->id, $validUpto);
        Verification::reopenLicence($driver->user_id);
    }
}

<?php

namespace App\Models;

use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Model;

class DriverLicence extends Model
{
    protected $guarded = ['id'];

    public static function forDriver(int $driverId): ?self
    {
        return static::where('driver_id', $driverId)->first();
    }

    public static function takenByOther(string $numberHash, int $driverId): bool
    {
        return static::where('number_hash', $numberHash)->where('driver_id', '!=', $driverId)->exists();
    }

    public static function saveFor(int $driverId, array $values): void
    {
        static::updateOrCreate(['driver_id' => $driverId], $values);
    }

    public static function markVerified(int $driverId): void
    {
        static::setStatus($driverId, VerificationStatus::Verified);
    }

    /** A new scan of the licence is waiting; a renewal also moves the expiry date. */
    public static function recheck(int $driverId, ?string $validUpto): void
    {
        if (! $licence = static::forDriver($driverId)) {
            return;
        }

        $expiry = $licence->valid_transport ? 'valid_transport' : 'valid_non_transport';
        $licence->update(['verification_status_id' => VerificationStatus::UnderReview->value] + ($validUpto ? [$expiry => $validUpto] : []));
    }

    public static function setStatusOfUser(int $userId, bool $verified): void
    {
        if ($driverId = Driver::where('user_id', $userId)->value('id')) {
            static::setStatus($driverId, $verified ? VerificationStatus::Verified : VerificationStatus::Failed);
        }
    }

    public static function setStatus(int $driverId, VerificationStatus $status): void
    {
        static::where('driver_id', $driverId)->update(['verification_status_id' => $status->value]);
    }
}

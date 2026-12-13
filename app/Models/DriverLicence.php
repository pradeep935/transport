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
        static::where('driver_id', $driverId)->update(['verification_status_id' => VerificationStatus::Verified->value]);
    }
}

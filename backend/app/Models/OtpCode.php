<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OtpCode extends Model
{
    protected $guarded = ['id'];

    /** Codes for this destination and purpose that can still be used. */
    public static function open(string $destination, int $purposeId)
    {
        return static::where('destination', $destination)->where('otp_purpose_id', $purposeId)
            ->whereNull('used_at')->where('expires_at', '>', date('Y-m-d H:i:s'));
    }

    public static function expire(string $destination, int $purposeId): void
    {
        static::open($destination, $purposeId)->update(['expires_at' => date('Y-m-d H:i:s')]);
    }

    /** Counts one try in a single statement, so parallel guesses cannot exceed the limit. */
    public static function countTry(int $id, int $max): bool
    {
        return (bool) static::where('id', $id)->where('attempts', '<', $max)->increment('attempts');
    }

    public static function markUsed(int $id): bool
    {
        return static::where('id', $id)->whereNull('used_at')->update(['used_at' => date('Y-m-d H:i:s')]) === 1;
    }
}

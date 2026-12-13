<?php

namespace App\Models;

use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Model;

class Verification extends Model
{
    protected $guarded = ['id'];

    /** No verification provider is connected: every number waits for a person to check it. */
    public static function queue(string $type, string $maskedNumber, array $owner): void
    {
        static::updateOrCreate(
            $owner + ['verification_type_id' => Master::idByCode('verification_types', $type), 'provider' => 'manual'],
            ['verification_status_id' => VerificationStatus::UnderReview->value, 'masked_number' => $maskedNumber],
        );
    }

    /** $column is "party_id" or "user_id". */
    public static function markVerified(string $column, int $id): void
    {
        static::where($column, $id)->update(['verification_status_id' => VerificationStatus::Verified->value, 'verified_at' => date('Y-m-d H:i:s')]);
    }

    /** The business numbers of an account, with their type code. */
    public static function ofParty(int $partyId)
    {
        return static::join('verification_types as t', 't.id', '=', 'verifications.verification_type_id')->where('party_id', $partyId)
            ->orderBy('t.id')->toBase()->get(['t.name', 'verifications.masked_number', 'verifications.verification_status_id']);
    }
}

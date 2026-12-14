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

    /** KYC numbers of an account and of the people in it. */
    public static function forReview(?int $partyId, array $userIds)
    {
        return static::join('verification_types as t', 't.id', '=', 'verifications.verification_type_id')
            ->where(fn ($q) => $q->where('party_id', $partyId ?? 0)->orWhereIn('user_id', $userIds))
            ->orderBy('t.id')->toBase()
            ->get(['verifications.id', 't.name', 'verifications.masked_number', 'verifications.verification_status_id', 'verifications.provider', 'verifications.verified_at', 'verifications.failure_code']);
    }

    public function isDrivingLicence(): bool
    {
        return $this->verification_type_id === Master::idByCode('verification_types', 'dl');
    }

    public function judge(bool $verify): void
    {
        $this->update([
            'verification_status_id' => ($verify ? VerificationStatus::Verified : VerificationStatus::Failed)->value,
            'verified_at' => $verify ? date('Y-m-d H:i:s') : null,
        ]);
    }

    public static function reopenLicence(int $userId): void
    {
        static::where('user_id', $userId)->where('verification_type_id', Master::idByCode('verification_types', 'dl'))
            ->update(['verification_status_id' => VerificationStatus::UnderReview->value, 'verified_at' => null]);
    }

    /** $column is "party_id" or "user_id". */
    public static function hasFailed(string $column, int $id): bool
    {
        return static::where($column, $id)->where('verification_status_id', VerificationStatus::Failed->value)->exists();
    }

    /** The business numbers of an account, with their type code. */
    public static function ofParty(int $partyId)
    {
        return static::join('verification_types as t', 't.id', '=', 'verifications.verification_type_id')->where('party_id', $partyId)
            ->orderBy('t.id')->toBase()->get(['t.name', 'verifications.masked_number', 'verifications.verification_status_id']);
    }
}

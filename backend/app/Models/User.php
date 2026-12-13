<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

/** Login account. Who the person is comes from `drivers` or `organization_members`. */
#[Fillable(['mobile', 'email', 'password', 'language_id', 'signup_type_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public static function recordConsent(int $userId, int $policyVersionId, ?string $ip): void
    {
        DB::table('consents')->insert([
            'user_id' => $userId, 'policy_version_id' => $policyVersionId, 'accepted_at' => date('Y-m-d H:i:s'),
            'ip_address' => $ip, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function signOutEverywhere(): void
    {
        DB::table('sessions')->where('user_id', $this->id)->delete();
    }

    /** The person's name, or their company's. */
    public static function displayName(?int $userId): string
    {
        $driver = Driver::where('user_id', $userId)->first();

        return $driver ? $driver->fullName() : (OrganizationMember::companyNameOf($userId) ?? 'User');
    }
}

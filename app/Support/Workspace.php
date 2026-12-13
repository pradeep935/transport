<?php

namespace App\Support;

use App\Enums\AccountStatus;
use App\Enums\PartyType;
use App\Models\Driver;
use App\Models\OrganizationMember;
use App\Models\Party;
use App\Models\User;

/** Who the signed-in user is acting for. Every workspace query is limited to this party. */
final class Workspace
{
    private function __construct(
        public readonly User $user,
        public readonly Party $party,
        public readonly PartyType $type,
        public readonly ?Driver $driver,
        public readonly ?OrganizationMember $member,
        private readonly array $permissions,
    ) {}

    public static function for(User $user): ?self
    {
        $driver = Driver::where('user_id', $user->id)->first();

        // An owner driver is their own party.
        if ($driver?->party_id) {
            return new self($user, $driver->party, PartyType::OwnerDriver, $driver, null, OrganizationMember::ownerDriverPermissions());
        }

        $member = OrganizationMember::where('user_id', $user->id)->whereNull('deactivated_at')
            ->whereIn('account_status_id', [AccountStatus::Draft->value, AccountStatus::PendingReview->value, AccountStatus::Approved->value, AccountStatus::Suspended->value])
            ->orderByDesc('is_primary')->first();

        if (! $member) {
            return null;
        }

        $party = $member->organization->party;

        return new self($user, $party, PartyType::from($party->party_type_id), $driver, $member, $member->permissionCodes());
    }

    public function can(string $module): bool
    {
        return in_array($module, $this->permissions, true);
    }

    public function isManufacturer(): bool
    {
        return $this->type === PartyType::Manufacturer;
    }

    public function isCarrier(): bool
    {
        return ! $this->isManufacturer();
    }

    public function isApproved(): bool
    {
        return $this->party->account_status_id === AccountStatus::Approved->value;
    }

    /** "manufacturer", "transporter" or "driver": the three faces of the workspace. */
    public function role(): string
    {
        return match ($this->type) {
            PartyType::Manufacturer => 'manufacturer',
            PartyType::Transporter => 'transporter',
            PartyType::OwnerDriver => 'driver',
        };
    }

    public function permissions(): array
    {
        return $this->permissions;
    }
}

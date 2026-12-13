<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/** Wheeltrack's own staff. A separate login from customers. */
class Admin extends Authenticatable
{
    protected $guarded = ['id'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'two_factor_secret' => 'encrypted'];
    }

    public function usesTwoFactor(): bool
    {
        return (bool) $this->two_factor_confirmed_at;
    }

    public function roleCode(): string
    {
        return Master::code('roles', $this->role_id);
    }

    /** Reviewers decide registrations; only an admin can suspend or restore an account. */
    public function isPlatformAdmin(): bool
    {
        return $this->roleCode() === 'platform_admin';
    }
}

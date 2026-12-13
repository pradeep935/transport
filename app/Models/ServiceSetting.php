<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;

/** Accounts and keys of outside services, entered in the admin panel instead of .env. */
class ServiceSetting extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['settings'];

    protected function casts(): array
    {
        return ['settings' => 'encrypted:array', 'is_active' => 'boolean'];
    }

    public static function forCode(string $code): self
    {
        return static::firstOrNew(['code' => $code]);
    }

    /** Saved values; empty if APP_KEY changed and they can no longer be read. */
    public function values(): array
    {
        try {
            return $this->settings ?? [];
        } catch (DecryptException $e) {
            report($e);

            return [];
        }
    }

    /** The values of a switched-on service, or nothing. */
    public static function active(string $code): array
    {
        return static::where('code', $code)->where('is_active', true)->first()?->values() ?? [];
    }
}

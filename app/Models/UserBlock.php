<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A user who may not post or comment in the community. */
class UserBlock extends Model
{
    protected $guarded = ['id'];

    private static function running()
    {
        return static::where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', date('Y-m-d H:i:s')));
    }

    public static function isBlocked(int $userId): bool
    {
        return self::running()->where('user_id', $userId)->exists();
    }

    public static function block(int $userId, int $adminId, string $reason, ?int $days): void
    {
        static::create(['user_id' => $userId, 'admin_id' => $adminId, 'reason' => $reason, 'ends_at' => $days ? date('Y-m-d H:i:s', strtotime("+$days days")) : null]);
    }

    public static function lift(int $id): void
    {
        static::whereKey($id)->update(['ends_at' => date('Y-m-d H:i:s')]);
    }

    public static function current()
    {
        return self::running()->orderByDesc('id')->limit(100)->get();
    }
}

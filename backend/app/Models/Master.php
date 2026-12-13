<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;

/** The fixed lists (states, vehicle types, statuses and so on). Names by ID are read once per request. */
final class Master
{
    private static array $cache = [];

    public static function name(string $table, ?int $id): ?string
    {
        if (! $id) {
            return null;
        }

        self::$cache[$table] ??= DB::table($table)->pluck('name', 'id')->all();

        return self::$cache[$table][$id] ?? null;
    }

    public static function options(string $table): array
    {
        return DB::table($table)->where('is_active', true)->orderBy('sort_order')->get(['id', 'name'])->all();
    }

    public static function idByCode(string $table, string $code): ?int
    {
        return DB::table($table)->where('code', $code)->value('id');
    }

    public static function idByName(string $table, string $name): ?int
    {
        return DB::table($table)->where('name', $name)->value('id');
    }

    public static function code(string $table, int $id): ?string
    {
        return DB::table($table)->where('id', $id)->value('code');
    }

    public static function minTons(int $payloadClassId): float
    {
        return (float) DB::table('payload_classes')->where('id', $payloadClassId)->value('tons_min');
    }

    public static function payloadClassFor(float $tons): ?int
    {
        return DB::table('payload_classes')->where('tons_min', '<=', $tons)->orderByDesc('tons_min')->value('id');
    }

    public static function idsByNames(string $table, array $names): array
    {
        return DB::table($table)->whereIn('name', $names)->pluck('id')->all();
    }

    public static function flush(): void
    {
        self::$cache = [];
    }
}

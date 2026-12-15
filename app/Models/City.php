<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class City extends Model
{
    protected $guarded = ['id'];

    public static function withState(int $id): ?self
    {
        return static::join('states', 'states.id', '=', 'cities.state_id')->where('cities.id', $id)
            ->first(['cities.name', 'states.name as state_name']);
    }

    /** Cities with coordinates, so that distance can be shown. */
    public static function located()
    {
        return static::whereNotNull('latitude')->orderBy('name')->get(['id', 'name', 'latitude', 'longitude']);
    }

    public static function forDropdown()
    {
        return static::where('is_active', true)->orderBy('name')->get(['id', 'name', 'state_id']);
    }

    /** City names keyed by ID. */
    public static function namesOf($ids)
    {
        return static::whereIn('id', $ids)->pluck('name', 'id');
    }

    public static function idByName(int $stateId, string $name): ?int
    {
        return static::where('state_id', $stateId)->where('name', $name)->value('id');
    }
}

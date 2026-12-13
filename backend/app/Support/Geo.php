<?php

namespace App\Support;

use App\Models\City;

final class Geo
{
    /** Straight-line distance × 1.3 as a stand-in for road distance until a maps service is connected. */
    public static function distance(int $fromCityId, int $toCityId): ?int
    {
        $cities = City::whereIn('id', [$fromCityId, $toCityId])->get()->keyBy('id');
        $a = $cities->get($fromCityId);
        $b = $cities->get($toCityId);

        if (! $a?->latitude || ! $b?->latitude) {
            return null;
        }

        $h = sin(deg2rad($b->latitude - $a->latitude) / 2) ** 2
            + cos(deg2rad($a->latitude)) * cos(deg2rad($b->latitude)) * sin(deg2rad($b->longitude - $a->longitude) / 2) ** 2;

        return (int) round(12742 * asin(sqrt($h)) * 1.3);
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** States and districts from the list the registration screens already use. */
class LocationSeeder extends Seeder
{
    /** Cities people name that are not district names in the list. */
    private const EXTRA = ['Delhi' => ['Delhi'], 'Maharashtra' => ['Mumbai'], 'Uttar Pradesh' => ['Kanpur'], 'Karnataka' => ['Bengaluru'], 'Assam' => ['Guwahati']];

    private const COORDINATES = [
        'Jaipur' => [26.91, 75.79], 'Delhi' => [28.61, 77.21], 'Mumbai' => [19.08, 72.88], 'Lucknow' => [26.85, 80.95], 'Guwahati' => [26.14, 91.74],
        'Gurugram' => [28.46, 77.03], 'Ludhiana' => [30.90, 75.86], 'Ahmedabad' => [23.02, 72.57], 'Pune' => [18.52, 73.86], 'Bengaluru' => [12.97, 77.59],
        'Surat' => [21.17, 72.83], 'Indore' => [22.72, 75.86], 'Kanpur' => [26.45, 80.33], 'Nagpur' => [21.15, 79.09], 'Kolkata' => [22.57, 88.36],
        'Chennai' => [13.08, 80.27], 'Hyderabad' => [17.39, 78.49],
    ];

    public function run(): void
    {
        $locations = json_decode(file_get_contents(__DIR__.'/data/locations.json'), true, flags: JSON_THROW_ON_ERROR);
        $now = date('Y-m-d H:i:s');

        DB::transaction(function () use ($locations, $now) {
            $order = 0;

            foreach ($locations as $state => $districts) {
                $stateCode = Str::slug($state, '_');
                DB::table('states')->insertOrIgnore(['code' => $stateCode, 'name' => $state, 'sort_order' => ++$order, 'created_at' => $now, 'updated_at' => $now]);
                $stateId = DB::table('states')->where('code', $stateCode)->value('id');

                foreach (array_unique(array_merge($districts, self::EXTRA[$state] ?? [])) as $city) {
                    DB::table('cities')->insertOrIgnore([
                        'code' => $stateCode.'.'.Str::slug($city, '_'), 'name' => $city, 'state_id' => $stateId,
                        'latitude' => self::COORDINATES[$city][0] ?? null, 'longitude' => self::COORDINATES[$city][1] ?? null,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }
        });
    }
}

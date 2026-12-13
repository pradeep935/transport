<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Only reference data. No demo users: accounts are created through registration. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([MasterSeeder::class, LocationSeeder::class, PolicySeeder::class]);
    }
}

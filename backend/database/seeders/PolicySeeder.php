<?php

namespace Database\Seeders;

use App\Enums\PolicyType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Version 1 of the policy texts, taken from the existing screens. They still need legal review.
 * A published version is never edited: add a new version instead, so consents stay provable.
 */
class PolicySeeder extends Seeder
{
    public function run(): void
    {
        $policies = json_decode(file_get_contents(__DIR__.'/data/policies.json'), true, flags: JSON_THROW_ON_ERROR);
        $now = date('Y-m-d H:i:s');

        foreach (PolicyType::cases() as $type) {
            DB::table('policy_versions')->insertOrIgnore([
                'policy_type_id' => $type->value, 'version' => 1,
                'body' => json_encode($policies[Str::snake($type->name)], JSON_UNESCAPED_UNICODE),
                'published_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Business partner categories as account types, after Manufacturer, Transporter and Owner Driver (IDs 1 to 3). */
    private const TYPES = [
        4 => ['partner_oem_parts', 'OEM / Parts', 'ओईएम / पार्ट्स'],
        5 => ['partner_insurance', 'Insurance', 'बीमा'],
        6 => ['partner_gps', 'GPS Companies', 'जीपीएस कंपनियां'],
        7 => ['partner_vehicle_manufacturer', 'Vehicle Manufacturer', 'वाहन निर्माता'],
    ];

    public function up(): void
    {
        $now = date('Y-m-d H:i:s');

        foreach (self::TYPES as $id => [$code, $name, $nameHi]) {
            DB::table('party_types')->insertOrIgnore([
                'id' => $id, 'code' => $code, 'name' => $name, 'name_hi' => $nameHi, 'sort_order' => $id, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('party_types')->whereIn('id', array_keys(self::TYPES))
            ->whereNotIn('id', DB::table('parties')->select('party_type_id'))->delete();
    }
};

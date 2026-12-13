<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MasterSeeder extends Seeder
{
    /** Default permissions of the company roles (same as the earlier schema, plus the load and trip modules). */
    private const ROLE_PERMISSIONS = [
        'company_admin' => ['overview', 'profile', 'representatives', 'vehicles', 'drivers', 'assignments', 'documents', 'audit', 'loads', 'bids', 'trips', 'payments', 'messages'],
        'authorized_representative' => ['overview', 'profile', 'vehicles', 'drivers', 'assignments', 'documents', 'loads', 'bids', 'trips', 'messages'],
        'operations_manager' => ['overview', 'vehicles', 'drivers', 'assignments', 'loads', 'bids', 'trips', 'messages'],
        'fleet_manager' => ['overview', 'vehicles', 'assignments', 'trips'],
        'driver_association_manager' => ['overview', 'drivers', 'messages'],
        'document_compliance_manager' => ['overview', 'profile', 'documents'],
        'finance_manager' => ['overview', 'profile', 'payments'],
        'viewer' => ['overview'],
    ];

    public function run(): void
    {
        $masters = require __DIR__.'/data/masters.php';
        $now = date('Y-m-d H:i:s');

        DB::transaction(function () use ($masters, $now) {
            foreach ($masters as $table => $rows) {
                $id = 0;

                foreach ($rows as $code => $row) {
                    $values = ['code' => $code, 'name' => $row[0], 'name_hi' => $row[1], 'sort_order' => ++$id] + ($row[2] ?? []);
                    $this->put($table, $id, $values, $now);
                }
            }

            $roles = DB::table('roles')->pluck('id', 'code');
            $permissions = DB::table('permissions')->pluck('id', 'code');

            foreach (self::ROLE_PERMISSIONS as $role => $codes) {
                foreach ($codes as $code) {
                    DB::table('role_permissions')->insertOrIgnore([
                        'role_id' => $roles[$role], 'permission_id' => $permissions[$code], 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }
        });
    }

    /** Insert with a fixed ID, or refresh the labels if the row already exists. */
    private function put(string $table, int $id, array $values, $now): void
    {
        $existing = DB::table($table)->where('id', $id)->first();

        if ($existing && $existing->code !== $values['code']) {
            throw new \RuntimeException("$table id $id is '{$existing->code}', refusing to renumber it to '{$values['code']}'.");
        }

        $existing
            ? DB::table($table)->where('id', $id)->update($values + ['updated_at' => $now])
            : DB::table($table)->insert(['id' => $id] + $values + ['created_at' => $now, 'updated_at' => $now]);
    }
}

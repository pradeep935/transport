<?php

namespace App\Support;

use App\Models\Admin;
use App\Models\AuditLog;

/** Append-only record of who did what. */
final class Audit
{
    public static function admin(Admin $admin, string $action, string $table, int $id, ?int $partyId = null, array $details = []): void
    {
        AuditLog::record([
            'admin_id' => $admin->id, 'party_id' => $partyId, 'action' => $action, 'subject_table' => $table, 'subject_id' => $id,
            'details' => $details ? json_encode($details) : null, 'ip_address' => request()->ip(),
        ]);
    }
}

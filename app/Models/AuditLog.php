<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $guarded = ['id'];

    public static function record(array $values): void
    {
        static::create($values);
    }

    /** Newest first, with who did it and to which account. The action search matches the start of the action so it can use an index. */
    public static function listing(string $search = '', string $table = '', int $adminId = 0, int $perPage = 50)
    {
        return static::leftJoin('admins as a', 'a.id', '=', 'audit_logs.admin_id')->leftJoin('parties as p', 'p.id', '=', 'audit_logs.party_id')
            ->when($search !== '', fn ($q) => $q->where('audit_logs.action', 'like', addcslashes($search, '%_\\').'%'))
            ->when($table !== '', fn ($q) => $q->where('audit_logs.subject_table', $table))
            ->when($adminId, fn ($q) => $q->where('audit_logs.admin_id', $adminId))
            ->orderByDesc('audit_logs.id')
            ->select('audit_logs.id', 'audit_logs.action', 'audit_logs.subject_table', 'audit_logs.subject_id', 'audit_logs.ip_address', 'audit_logs.created_at', 'a.name', 'p.display_name')
            ->paginate($perPage)->withQueryString();
    }

    /** The kinds of record that appear in the log. */
    public static function tables(): array
    {
        return static::distinct()->orderBy('subject_table')->pluck('subject_table')->all();
    }

    /** One account's own log, optionally narrowed to one kind of record or one user. */
    public static function ofParty(int $partyId, ?string $table = null, ?int $userId = null)
    {
        return static::where('party_id', $partyId)
            ->when($table, fn ($q) => $q->where('subject_table', $table))
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->orderByDesc('id')->limit(200)->get();
    }
}

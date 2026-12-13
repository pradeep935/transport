<?php

namespace App\Models;

use App\Enums\AccountStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ApprovalRequest extends Model
{
    protected $guarded = ['id'];

    public static function submit(int $partyId, array $snapshot): void
    {
        $request = static::create([
            'party_id' => $partyId, 'account_status_id' => AccountStatus::PendingReview->value,
            'version' => (int) static::where('party_id', $partyId)->max('version') + 1,
            'snapshot' => json_encode($snapshot), 'submitted_at' => date('Y-m-d H:i:s'),
        ]);
        self::addHistory($request->id, null, AccountStatus::PendingReview->value);
    }

    public static function latestFor(int $partyId): ?self
    {
        return static::where('party_id', $partyId)->latest('version')->first();
    }

    public function decide(int $fromStatusId, int $toStatusId, ?string $remarks, ?int $adminId): void
    {
        $this->update(['account_status_id' => $toStatusId, 'decided_at' => date('Y-m-d H:i:s'), 'decided_by_admin_id' => $adminId, 'remarks' => $remarks]);
        self::addHistory($this->id, $fromStatusId, $toStatusId, $remarks, $adminId);
    }

    private static function addHistory(int $requestId, ?int $from, int $to, ?string $remarks = null, ?int $adminId = null): void
    {
        DB::table('approval_history')->insert([
            'approval_request_id' => $requestId, 'from_status_id' => $from, 'to_status_id' => $to, 'admin_id' => $adminId, 'remarks' => $remarks,
            'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function historyOf(int $partyId)
    {
        return DB::table('approval_history as h')->join('approval_requests as r', 'r.id', '=', 'h.approval_request_id')
            ->leftJoin('admins as a', 'a.id', '=', 'h.admin_id')->where('r.party_id', $partyId)->orderByDesc('h.id')
            ->get(['h.id', 'h.to_status_id', 'h.remarks', 'h.created_at', 'a.name', 'r.version']);
    }
}

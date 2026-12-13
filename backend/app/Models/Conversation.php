<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Conversation extends Model
{
    protected $table = 'conversations';

    protected $guarded = ['id'];

    public static function idsOfUser(int $userId)
    {
        return DB::table('conversation_members')->where('user_id', $userId)->pluck('conversation_id');
    }

    /** The thread of this kind that all these users are in. */
    public static function between(int $typeId, ?int $loadId, ?int $tripId, array $userIds): ?self
    {
        $query = static::where('conversation_type_id', $typeId)->where('load_id', $loadId)->where('trip_id', $tripId);

        foreach ($userIds as $userId) {
            $query->whereIn('id', DB::table('conversation_members')->where('user_id', $userId)->select('conversation_id'));
        }

        return $query->first();
    }

    public function addMember(int $userId): void
    {
        DB::table('conversation_members')->insert(['conversation_id' => $this->id, 'user_id' => $userId, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
    }

    public function hasMember(int $userId): bool
    {
        return DB::table('conversation_members')->where('conversation_id', $this->id)->where('user_id', $userId)->exists();
    }

    public function otherMemberId(int $userId): ?int
    {
        return DB::table('conversation_members')->where('conversation_id', $this->id)->where('user_id', '!=', $userId)->value('user_id');
    }

    public function loadCode(): ?string
    {
        return Load::withTrashed()->whereKey($this->load_id ?? Trip::whereKey($this->trip_id)->value('load_id'))->value('load_code');
    }
}

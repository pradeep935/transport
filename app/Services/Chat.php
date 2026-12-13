<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Master;
use Illuminate\Support\Facades\DB;

class Chat
{
    /** Find or create the thread of this kind between these users. */
    public function open(string $type, ?int $loadId, ?int $tripId, array $userIds): Conversation
    {
        $typeId = Master::idByCode('conversation_types', $type);
        $users = array_values(array_unique($userIds));

        return Conversation::between($typeId, $loadId, $tripId, $users) ?? DB::transaction(function () use ($typeId, $loadId, $tripId, $users) {
            $conversation = Conversation::create(['conversation_type_id' => $typeId, 'load_id' => $loadId, 'trip_id' => $tripId]);

            foreach ($users as $userId) {
                $conversation->addMember($userId);
            }

            return $conversation;
        });
    }
}

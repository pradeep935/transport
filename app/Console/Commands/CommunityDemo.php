<?php

namespace App\Console\Commands;

use App\Enums\AccountStatus;
use App\Models\OrganizationMember;
use App\Models\Party;
use App\Models\Post;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Fills the community feed with sample posts for a client demo, using accounts that already exist.
 * It creates no logins. The posts it adds are remembered in storage/app/community-demo.json so
 * `community:demo remove` takes away exactly those and nothing else.
 */
class CommunityDemo extends Command
{
    private const MARKER = 'community-demo.json';

    protected $signature = 'community:demo {action=add : add or remove}';

    protected $description = 'Add or remove sample community posts written under existing approved accounts';

    /** Post type ID, incident type ID, place, text, hours ago. */
    private const POSTS = [
        [1, 4, 'NH48 · Shahpura', 'Heavy traffic near the Shahpura flyover. Add about 45 minutes to Delhi bound trips.', 3],
        [1, 5, 'Pune – Bengaluru highway · Satara', 'Light rain and low visibility on the ghat section. Drive slow.', 7],
        [2, null, 'Bhiwandi', 'Two 16 ton containers free for Gujarat this week. Message us for rates.', 14],
        [3, null, 'Sitapura, Jaipur', 'Our loading bay now works from 7 AM to 10 PM, Monday to Saturday.', 26],
        [1, 3, 'Ajmer Road, Jaipur', 'Service road closed for repair works. Use the Bhankrota diversion.', 40],
        [2, null, 'Chakan, Pune', 'Looking for regular carriers on the Pune to Chennai lane from next month.', 55],
        [1, 2, 'Delhi–Mumbai Expressway · Kota', 'A truck is broken down on the left lane. Keep to the right for the next 2 km.', 70],
        [4, null, 'Manesar', 'Good parking and food stop opposite the toll plaza, clean washrooms.', 96],
    ];

    private const COMMENTS = ['Thanks for the update.', 'Noted, we will start early.', 'Can we book a morning slot?', 'Sending details in a message.'];

    public function handle(): int
    {
        return match ($this->argument('action')) {
            'add' => $this->add(),
            'remove' => $this->remove(),
            default => $this->fail('Action must be add or remove.'),
        };
    }

    private function add(): int
    {
        if (Storage::disk('local')->exists(self::MARKER)) {
            $this->error('Sample posts are already added. Run `community:demo remove` first.');

            return self::FAILURE;
        }

        $authors = $this->authors();

        if (count($authors) < 2) {
            $this->error('Needs at least two approved accounts that can post. Approve some registrations first.');

            return self::FAILURE;
        }

        $ids = DB::transaction(function () use ($authors) {
            $ids = [];

            foreach (self::POSTS as $i => [$type, $incident, $place, $text, $hours]) {
                [$userId, $partyId] = $authors[$i % count($authors)];
                $at = date('Y-m-d H:i:s', strtotime("-$hours hours"));
                $post = Post::create(['user_id' => $userId, 'party_id' => $partyId, 'post_type_id' => $type, 'incident_type_id' => $incident, 'place' => $place, 'body' => $text]);
                Post::whereKey($post->id)->update(['created_at' => $at, 'updated_at' => $at]);
                $ids[] = $post->id;

                $others = array_values(array_filter($authors, fn ($a) => $a[0] !== $userId));

                foreach (array_slice($others, 0, ($i % 4) + 1) as [$readerId]) {
                    $post->toggleLike($readerId);
                }

                if ($i < count(self::COMMENTS) && $others) {
                    $post->addComment($others[0][0], $others[0][1], self::COMMENTS[$i]);
                }
            }

            return $ids;
        });

        Storage::disk('local')->put(self::MARKER, json_encode($ids));
        $this->info(count($ids).' sample posts added under '.count($authors).' existing accounts.');

        return self::SUCCESS;
    }

    private function remove(): int
    {
        if (! Storage::disk('local')->exists(self::MARKER)) {
            $this->warn('No sample posts to remove.');

            return self::SUCCESS;
        }

        $ids = json_decode(Storage::disk('local')->get(self::MARKER), true) ?: [];
        Post::withTrashed()->whereIn('id', $ids)->forceDelete();
        Storage::disk('local')->delete(self::MARKER);
        $this->info(count($ids).' sample posts removed.');

        return self::SUCCESS;
    }

    /**
     * Up to eight approved accounts that have someone who can sign in.
     *
     * @return list<array{int, int}> [user ID, party ID]
     */
    private function authors(): array
    {
        $authors = [];

        foreach (Party::where('account_status_id', AccountStatus::Approved->value)->orderBy('id')->limit(30)->get() as $party) {
            $userId = $party->driver?->user_id
                ?? ($party->organization ? OrganizationMember::where('organization_id', $party->organization->id)->value('user_id') : null);

            if ($userId) {
                $authors[] = [$userId, $party->id];
            }
            if (count($authors) === 8) {
                break;
            }
        }

        return $authors;
    }
}

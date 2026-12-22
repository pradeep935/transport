<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Post extends Model
{
    use SoftDeletes;

    protected $table = 'posts';

    protected $guarded = ['id'];

    /** The newest visible posts (of one type, when given) with their author, without the ones this user reported. */
    public static function visibleTo(int $userId, int $limit = 20, int $typeId = 0)
    {
        return static::join('parties as y', 'y.id', '=', 'posts.party_id')
            ->whereNull('posts.hidden_at')
            ->whereNotIn('posts.id', DB::table('post_reports')->where('user_id', $userId)->select('post_id'))
            ->when($typeId, fn ($q) => $q->where('posts.post_type_id', $typeId))
            ->orderByDesc('posts.id')->limit($limit)
            ->get(['posts.*', 'y.display_name', 'y.party_type_id', 'y.account_status_id']);
    }

    /** Likes, comments (with who wrote them) and media files of these posts, each keyed by post ID. */
    public static function extrasFor($ids): array
    {
        return [
            DB::table('post_reactions')->whereIn('post_id', $ids)->get()->groupBy('post_id'),
            DB::table('post_comments as c')->leftJoin('parties as y', 'y.id', '=', 'c.party_id')->whereIn('c.post_id', $ids)->whereNull('c.deleted_at')
                ->orderBy('c.id')->get(['c.post_id', 'c.body', 'c.created_at', 'y.display_name'])->groupBy('post_id'),
            DB::table('post_media as m')->join('documents as d', 'd.id', '=', 'm.document_id')->whereIn('m.post_id', $ids)->get(['m.post_id', 'd.original_name', 'd.mime_type'])->keyBy('post_id'),
        ];
    }

    public function addMedia(int $documentId): void
    {
        DB::table('post_media')->insert(['post_id' => $this->id, 'document_id' => $documentId, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
    }

    /** The file attached to this post, if any. */
    public function media(): ?object
    {
        return DB::table('post_media as m')->join('documents as d', 'd.id', '=', 'm.document_id')->where('m.post_id', $this->id)->first(['d.storage_key', 'd.original_name', 'd.mime_type']);
    }

    public function toggleLike(int $userId): void
    {
        $mine = DB::table('post_reactions')->where('post_id', $this->id)->where('user_id', $userId);
        $mine->exists() ? $mine->delete() : DB::table('post_reactions')->insert(['post_id' => $this->id, 'user_id' => $userId, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
    }

    public function addComment(int $userId, ?int $partyId, string $body): void
    {
        DB::table('post_comments')->insert(['post_id' => $this->id, 'user_id' => $userId, 'party_id' => $partyId, 'body' => $body, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
    }

    public function report(int $userId, string $reason): void
    {
        DB::table('post_reports')->insertOrIgnore(['post_id' => $this->id, 'user_id' => $userId, 'reason' => $reason, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
    }

    /** "5 minutes ago" for a stored date and time. */
    public static function ago(string $dateTime): string
    {
        $seconds = max(1, time() - strtotime($dateTime));

        foreach (['year' => 31536000, 'month' => 2592000, 'week' => 604800, 'day' => 86400, 'hour' => 3600, 'minute' => 60, 'second' => 1] as $unit => $length) {
            if ($seconds >= $length) {
                $count = intdiv($seconds, $length);

                return "$count $unit".($count > 1 ? 's' : '').' ago';
            }
        }

        return 'just now';
    }

    /** Posts with reports nobody has looked at yet, oldest report first. */
    public static function reported()
    {
        $reports = DB::table('post_reports')->whereNull('report_action_id')->orderBy('id')->get()->groupBy('post_id');
        $posts = static::join('parties as y', 'y.id', '=', 'posts.party_id')->whereIn('posts.id', $reports->keys())
            ->orderBy('posts.id')->get(['posts.*', 'y.display_name']);

        return [$posts, $reports];
    }

    public function hasOpenReports(): bool
    {
        return DB::table('post_reports')->where('post_id', $this->id)->whereNull('report_action_id')->exists();
    }

    public function closeReports(int $adminId, int $actionId): void
    {
        DB::table('post_reports')->where('post_id', $this->id)->whereNull('report_action_id')
            ->update(['reviewed_by_admin_id' => $adminId, 'report_action_id' => $actionId, 'updated_at' => date('Y-m-d H:i:s')]);
    }

    /** Posts with a report nobody has looked at yet. */
    public static function reportedCount(): int
    {
        return DB::table('post_reports')->whereNull('report_action_id')->distinct()->count('post_id');
    }
}

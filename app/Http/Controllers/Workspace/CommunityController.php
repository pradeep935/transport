<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\Load;
use App\Models\Master;
use App\Models\Post;
use App\Models\UserBlock;
use App\Support\Files;
use App\Support\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CommunityController extends Controller
{
    public function index(Request $request, Workspace $ws): Response
    {
        $limit = min(100, max(20, (int) ceil((int) $request->query('limit', 20) / 20) * 20));
        $typeId = (int) $request->query('type');

        return Inertia::render('Workspace/Community', [
            'posts' => $posts = self::feed($ws, $limit, $typeId),
            'limit' => $limit,
            'typeId' => $typeId,
            'hasMore' => count($posts) >= $limit && $limit < 100,
            'types' => Master::options('post_types'),
            'incidents' => Master::options('incident_types'),
        ]);
    }

    /** Ranked by place on my routes, then verified authors, then newest. Posts I reported are gone for me. */
    public static function feed(Workspace $ws, int $limit, int $typeId = 0): array
    {
        $routes = Load::routesOf($ws->party->id);
        $cities = $routes->flatMap(fn ($r) => [Master::name('cities', $r->pickup_city_id), Master::name('cities', $r->drop_city_id)])->unique()->filter();

        $posts = Post::visibleTo($ws->user->id, $limit, $typeId);
        [$likes, $comments, $media] = Post::extrasFor($posts->pluck('id'));

        return $posts->map(fn ($p) => [
            'id' => $p->id,
            'type' => Master::name('post_types', $p->post_type_id),
            'incident' => Master::name('incident_types', $p->incident_type_id),
            'user' => $p->display_name,
            'role' => Master::name('party_types', $p->party_type_id),
            'verified' => $p->account_status_id === 5,
            'ago' => Post::ago($p->created_at),
            'place' => $p->place,
            'text' => $p->body,
            'media' => ($file = $media->get($p->id)) ? [
                'url' => "/app/posts/{$p->id}/media", 'name' => $file->original_name,
                'kind' => str_starts_with($file->mime_type, 'image/') ? 'image' : (str_starts_with($file->mime_type, 'video/') ? 'video' : 'file'),
            ] : null,
            'mine' => $p->user_id === $ws->user->id,
            'likes' => $likes->get($p->id)?->count() ?? 0,
            'liked' => (bool) $likes->get($p->id)?->contains('user_id', $ws->user->id),
            'comments' => ($comments->get($p->id) ?? collect())->map(fn ($c) => ['user' => $c->display_name ?? 'Wheeltrack user', 'text' => $c->body, 'ago' => Post::ago($c->created_at)])->all(),
            'near' => (bool) $cities->first(fn ($c) => $p->place && stripos($p->place, $c) !== false),
        ])->sortBy([['near', 'desc'], ['verified', 'desc'], ['id', 'desc']])->values()->all();
    }

    public function store(Request $request, Workspace $ws): RedirectResponse
    {
        $this->mayPost($ws);
        $data = $request->validate([
            'post_type_id' => ['required', Rule::exists('post_types', 'id')],
            'incident_type_id' => ['nullable', Rule::exists('incident_types', 'id')],
            'place' => ['nullable', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:2000'],
            'media' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,mp4', 'max:10240'],
        ]);

        DB::transaction(function () use ($data, $request, $ws) {
            $post = Post::create([
                'user_id' => $ws->user->id, 'party_id' => $ws->party->id, 'post_type_id' => $data['post_type_id'],
                // Incidents belong to road updates only.
                'incident_type_id' => (int) $data['post_type_id'] === 1 ? ($data['incident_type_id'] ?? null) : null,
                'place' => $data['place'] ?? null, 'body' => $data['body'],
            ]);

            if ($file = $request->file('media')) {
                $document = Files::store($file, 'post_media', $ws->user->id, ['party_id' => $ws->party->id]);
                $post->addMedia($document->id);
            }
        });

        return back()->with('status', 'Posted.');
    }

    public function like(Workspace $ws, Post $post): RedirectResponse
    {
        abort_if($post->hidden_at, 404);
        $post->toggleLike($ws->user->id);

        return back();
    }

    public function comment(Request $request, Workspace $ws, Post $post): RedirectResponse
    {
        abort_if($post->hidden_at, 404);
        $this->mayPost($ws);
        $body = $request->validate(['body' => ['required', 'string', 'max:1000']])['body'];
        $post->addComment($ws->user->id, $ws->party->id, $body);

        return back();
    }

    /** The attachment is private: only a signed-in member may open it, and only while the post is visible. */
    public function media(Post $post): BinaryFileResponse
    {
        abort_if($post->hidden_at, 404);
        $file = $post->media();
        abort_unless($file && Storage::disk('local')->exists($file->storage_key), 404);
        $type = in_array($file->mime_type, ['image/jpeg', 'image/png', 'video/mp4', 'application/pdf'], true) ? $file->mime_type : 'application/octet-stream';

        return response()->file(Storage::disk('local')->path($file->storage_key), ['Content-Type' => $type, 'X-Content-Type-Options' => 'nosniff']);
    }

    public function destroy(Workspace $ws, Post $post): RedirectResponse
    {
        abort_unless($post->user_id === $ws->user->id, 403);
        $post->delete();

        return back()->with('status', 'Post deleted.');
    }

    public function report(Workspace $ws, Post $post): RedirectResponse
    {
        $post->report($ws->user->id, 'Reported from the feed');

        return back()->with('status', 'Reported. The post is hidden for you until an admin reviews it.');
    }

    private function mayPost(Workspace $ws): void
    {
        if (UserBlock::isBlocked($ws->user->id)) {
            throw ValidationException::withMessages(['body' => 'You are blocked from posting. Contact Wheeltrack support.']);
        }
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Master;
use App\Models\Post;
use App\Models\User;
use App\Models\UserBlock;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Reported community posts and blocked users. */
class ModerationController extends Controller
{
    public function index(Request $request): Response
    {
        [$posts, $reports] = Post::reported();

        return Inertia::render('Admin/Reports', [
            'posts' => $posts->map(fn (Post $p) => [
                'id' => $p->id, 'author' => $p->display_name, 'body' => $p->body, 'place' => $p->place,
                'at' => date('d M Y, H:i', strtotime($p->created_at)),
                'reports' => $reports[$p->id]->map(fn ($r) => ['by' => User::displayName($r->user_id), 'reason' => $r->reason])->values(),
            ]),
            'blocks' => UserBlock::current()->map(fn (UserBlock $b) => [
                'id' => $b->id, 'user' => User::displayName($b->user_id), 'reason' => $b->reason,
                'until' => $b->ends_at ? date('d M Y', strtotime($b->ends_at)) : null,
            ]),
            'canBlock' => $request->user('admin')->isPlatformAdmin(),
        ]);
    }

    public function decide(Request $request, Post $post): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['dismissed', 'post_removed', 'user_blocked'])],
            'reason' => ['required_if:action,user_blocked', 'nullable', 'string', 'max:500'],
            'days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);
        $admin = $request->user('admin');
        abort_if($data['action'] === 'user_blocked' && ! $admin->isPlatformAdmin(), 403);
        abort_unless($post->hasOpenReports(), 422);

        DB::transaction(function () use ($data, $admin, $post) {
            $post->closeReports($admin->id, Master::idByCode('report_actions', $data['action']));

            if ($data['action'] !== 'dismissed') {
                $post->update(['hidden_at' => date('Y-m-d H:i:s')]);
            }
            if ($data['action'] === 'user_blocked') {
                UserBlock::block($post->user_id, $admin->id, $data['reason'], empty($data['days']) ? null : (int) $data['days']);
            }
            Audit::admin($admin, 'post.'.$data['action'], 'posts', $post->id, $post->party_id);
        });

        return back()->with('status', 'Done.');
    }

    public function unblock(Request $request, UserBlock $block): RedirectResponse
    {
        abort_unless($request->user('admin')->isPlatformAdmin(), 403);
        UserBlock::lift($block->id);
        Audit::admin($request->user('admin'), 'user.unblocked', 'user_blocks', $block->id);

        return back()->with('status', 'User unblocked.');
    }
}

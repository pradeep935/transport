<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Support\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MessageController extends Controller
{
    public function index(Workspace $ws): Response
    {
        $mine = Conversation::idsOfUser($ws->user->id);

        $threads = Conversation::whereIn('id', $mine)->latest('updated_at')->limit(30)->get()->map(function (Conversation $c) use ($ws) {
            $code = $c->loadCode();

            return [
                'id' => $c->id,
                'type' => $c->conversation_type_id,
                'with' => User::displayName($c->otherMemberId($ws->user->id)),
                'ref' => "Load $code",
                'items' => Message::where('conversation_id', $c->id)->orderBy('id')->get()
                    ->map(fn (Message $m) => ['id' => $m->id, 'me' => $m->sender_user_id === $ws->user->id, 'text' => $m->body])->all(),
            ];
        });

        return Inertia::render('Workspace/Messages', ['threads' => $threads]);
    }

    public function store(Request $request, Workspace $ws, Conversation $conversation): RedirectResponse
    {
        abort_unless($conversation->hasMember($ws->user->id), 403);
        $body = $request->validate(['body' => ['required', 'string', 'max:2000']])['body'];
        Message::create(['conversation_id' => $conversation->id, 'sender_user_id' => $ws->user->id, 'body' => $body]);
        $conversation->touch();

        return back();
    }
}

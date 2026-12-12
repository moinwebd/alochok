<?php

namespace App\Http\Controllers;

use App\Models\ChatThread;
use App\Services\ChatService;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $threads = ChatThread::with(['speaker', 'organiser'])
            ->where(function ($q) use ($user) {
                $q->where('organiser_id', $user->id);
                if ($user->isAdmin()) {
                    $q->orWhereNotNull('id');
                }
            })
            ->when(! $user->isAdmin(), function ($q) use ($user) {
                // Own profile AND every assisted profile.
                $speakerIds = $user->speaker()->pluck('id')
                    ->concat($user->assistedSpeakers()->pluck('id'))
                    ->unique()->all();
                if ($speakerIds) {
                    $q->orWhereIn('speaker_id', $speakerIds);
                }
            })
            ->orderByDesc('last_message_at')
            ->paginate(20);

        return view('chat.index', compact('threads'));
    }

    public function show(Request $request, ChatThread $thread)
    {
        abort_unless($thread->canAccess($request->user()), 403);
        $thread->messages()->where('user_id', '!=', $request->user()->id)
            ->whereNull('read_at')->update(['read_at' => now()]);

        return view('chat.show', ['thread' => $thread->load('messages.user', 'speaker')]);
    }

    public function store(Request $request, ChatThread $thread, ChatService $chat)
    {
        abort_unless($thread->canAccess($request->user()), 403);
        $data = $request->validate(['body' => 'required|string|max:1000']);
        $chat->send($thread, $request->user(), $data['body']);

        return back();
    }
}

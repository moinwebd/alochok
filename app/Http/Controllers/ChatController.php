<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Services\ChatService;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $speakerIds = $user->speaker()->pluck('id')
            ->concat($user->assistedSpeakers()->pluck('id'))
            ->unique()->values()->all();

        $threads = ChatThread::with(['speaker', 'organiser', 'booking'])
            ->when(! $user->isAdmin(), function ($q) use ($user, $speakerIds) {
                $q->where(function ($q) use ($user, $speakerIds) {
                    $q->where('organiser_id', $user->id);
                    if ($speakerIds) {
                        $q->orWhereIn('speaker_id', $speakerIds);
                    }
                });
            })
            ->orderByDesc('last_message_at')
            ->paginate(20);

        // Per-thread unread count for the viewer's side + the last
        // message preview, in two queries for the whole page.
        $threadIds = $threads->pluck('id')->all();
        $unreadCounts = [];
        $previews = [];
        if ($threadIds && ! $user->isAdmin()) {
            $unreadCounts = ChatMessage::query()
                ->join('chat_threads', 'chat_threads.id', '=', 'chat_messages.thread_id')
                ->join('speakers', 'speakers.id', '=', 'chat_threads.speaker_id')
                ->whereIn('chat_messages.thread_id', $threadIds)
                ->where(function ($query) use ($user, $speakerIds) {
                    $query->where(function ($q) use ($user) {
                        $q->where('chat_threads.organiser_id', $user->id)
                            ->whereColumn('chat_messages.user_id', '!=', 'chat_threads.organiser_id')
                            ->whereNull('chat_messages.organiser_read_at');
                    });
                    if ($speakerIds) {
                        // Speaker side: organiser AND admin messages
                        // count; the shared side's own (owner /
                        // assistant) messages never do.
                        $query->orWhere(function ($q) use ($speakerIds) {
                            $q->whereIn('chat_threads.speaker_id', $speakerIds)
                                ->whereColumn('chat_messages.user_id', '!=', 'speakers.user_id')
                                ->where(function ($q2) {
                                    $q2->whereNull('speakers.assistant_user_id')
                                        ->orWhereColumn('chat_messages.user_id', '!=', 'speakers.assistant_user_id');
                                })
                                ->whereNull('chat_messages.speaker_read_at');
                        });
                    }
                })
                ->groupBy('chat_messages.thread_id')
                ->selectRaw('chat_messages.thread_id, COUNT(*) as unread')
                ->pluck('unread', 'chat_messages.thread_id')
                ->all();
        }
        if ($threadIds) {
            foreach (ChatMessage::with('user')->whereIn('thread_id', $threadIds)
                ->orderByDesc('id')->get() as $message) {
                $previews[$message->thread_id] ??= $message;
            }
        }

        return view('chat.index', compact('threads', 'unreadCounts', 'previews'));
    }

    public function show(Request $request, ChatThread $thread)
    {
        $user = $request->user();
        abort_unless($thread->canAccess($user), 403);

        // Mark ONLY the viewer's side read. An admin who is merely
        // observing marks nothing — the participants' unread
        // badges must survive an admin look.
        $isOrganiser = $thread->organiser_id === $user->id;
        $isSpeakerSide = $thread->speaker
            && ($thread->speaker->user_id === $user->id
                || $thread->speaker->assistant_user_id === $user->id);

        if ($isOrganiser) {
            $thread->messages()
                ->where('user_id', '!=', $thread->organiser_id)
                ->whereNull('organiser_read_at')
                ->update(['organiser_read_at' => now()]);
            $thread->messages()
                ->where('user_id', '!=', $thread->organiser_id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        } elseif ($isSpeakerSide) {
            // Everything from outside the speaker side (organiser
            // and admin) is read by opening the thread; the shared
            // side's own messages are untouched.
            $outsideSpeakerSide = function ($q) use ($thread) {
                $q->where('user_id', '!=', $thread->speaker->user_id);
                if ($thread->speaker->assistant_user_id) {
                    $q->where('user_id', '!=', $thread->speaker->assistant_user_id);
                }
            };
            $thread->messages()
                ->where($outsideSpeakerSide)
                ->whereNull('speaker_read_at')
                ->update(['speaker_read_at' => now()]);
            $thread->messages()
                ->where($outsideSpeakerSide)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        }

        if ($isOrganiser || $isSpeakerSide) {
            // Reading the thread clears its chat notifications.
            $user->unreadNotifications()->get()
                ->filter(fn ($n) => ($n->data['type'] ?? null) === 'chat_message'
                    && (int) ($n->data['thread_id'] ?? 0) === $thread->id)
                ->each(fn ($n) => $n->markAsRead());
        }

        return view('chat.show', ['thread' => $thread->load('messages.user', 'speaker', 'organiser', 'booking')]);
    }

    public function store(Request $request, ChatThread $thread, ChatService $chat)
    {
        abort_unless($thread->canAccess($request->user()), 403);
        // M4: a removed speaker's chat is read-only for the two
        // parties (admin may still write to settle obligations).
        if ($thread->speaker?->trashed() && ! $request->user()->isAdmin()) {
            return back()->withErrors(['body' =>
                'বক্তার প্রোফাইল সরিয়ে ফেলা হয়েছে — এই কথোপকথন এখন শুধু পড়া যাবে, নতুন বার্তা পাঠানো যাবে না। প্রয়োজনে অ্যাডমিনের সঙ্গে যোগাযোগ করুন।']);
        }
        $data = $request->validate(['body' => 'required|string|max:1000']);
        $chat->send($thread, $request->user(), $data['body']);

        return back();
    }
}

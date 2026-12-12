<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Speaker;
use App\Models\User;
use App\Notifications\ChatMessageNotification;

/**
 * One thread per speaker + organiser (+ booking when the chat is
 * about a booking). Text only. Sending is throttled per user by
 * the named 'chat-messages' limiter (10/minute).
 *
 * Read state is per side: organiser-sent messages are read via
 * speaker_read_at (owner or assistant — one speaker side),
 * speaker-side messages via organiser_read_at. Admin messages
 * are outside both sides: unread for organiser AND speaker side
 * until each opens the thread.
 */
class ChatService
{
    public function threadFor(Speaker $speaker, User $organiser, ?Booking $booking = null): ChatThread
    {
        return ChatThread::firstOrCreate([
            'speaker_id' => $speaker->id,
            'organiser_id' => $organiser->id,
            'booking_id' => $booking?->id,
        ], [
            'subject' => $booking
                ? 'বুকিং — '.$booking->date->format('d M Y')
                : 'সাধারণ বার্তা',
        ]);
    }

    public function send(ChatThread $thread, User $user, string $body): ChatMessage
    {
        $message = $thread->messages()->create([
            'user_id' => $user->id,
            'body' => trim($body),
        ]);
        $isOrganiser = $thread->organiser_id === $user->id;
        $isSpeakerSide = $thread->speaker
            && ($thread->speaker->user_id === $user->id
                || $thread->speaker->assistant_user_id === $user->id);

        // The sender's own side has obviously read it. An admin is
        // on neither side, so neither column is stamped — the
        // message stays unread for organiser and speaker side.
        if ($isOrganiser) {
            $message->forceFill(['organiser_read_at' => now()])->save();
        } elseif ($isSpeakerSide) {
            $message->forceFill(['speaker_read_at' => now()])->save();
        }
        $thread->update(['last_message_at' => now()]);

        // Notify the other side. When the organiser writes, both the
        // speaker and their assistant need to know. When the speaker
        // side writes, only the organiser does — owner and assistant
        // share one side (and one unread badge), so notifying the
        // other member would announce a message the badge can
        // never show. An admin writes to both sides.
        if ($isOrganiser) {
            foreach ([$thread->speaker->user, $thread->speaker->assistant] as $recipient) {
                if ($recipient && $recipient->id !== $user->id) {
                    $this->notifyCoalesced($recipient, $thread, $message);
                }
            }
        } elseif ($isSpeakerSide) {
            if ($thread->organiser && $thread->organiser->id !== $user->id) {
                $this->notifyCoalesced($thread->organiser, $thread, $message);
            }
        } else {
            if ($thread->organiser && $thread->organiser->id !== $user->id) {
                $this->notifyCoalesced($thread->organiser, $thread, $message);
            }
            foreach ([$thread->speaker->user, $thread->speaker->assistant] as $recipient) {
                if ($recipient && $recipient->id !== $user->id) {
                    $this->notifyCoalesced($recipient, $thread, $message);
                }
            }
        }

        return $message;
    }

    /**
     * One unread notification per thread per recipient: a burst of
     * messages updates the existing unread notification (latest
     * excerpt + count) instead of stacking a new one each time.
     */
    private function notifyCoalesced(User $recipient, ChatThread $thread, ChatMessage $message): void
    {
        $existing = $recipient->unreadNotifications()
            ->latest('created_at')->get()
            ->first(fn ($n) => ($n->data['type'] ?? null) === 'chat_message'
                && (int) ($n->data['thread_id'] ?? 0) === $thread->id);

        if ($existing) {
            $data = $existing->data;
            $data['from'] = $message->user->name;
            $data['excerpt'] = mb_substr($message->body, 0, 80);
            $data['count'] = (int) ($data['count'] ?? 1) + 1;
            $existing->forceFill(['data' => $data])->save();

            return;
        }

        \App\Support\SafeNotify::send($recipient, new ChatMessageNotification($thread, $message));
    }
}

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
 * speaker-side messages via organiser_read_at.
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
        // The sender's own side has obviously read it.
        $ownColumn = $thread->organiser_id === $user->id
            ? 'organiser_read_at'
            : 'speaker_read_at';
        $message->forceFill([$ownColumn => now()])->save();
        $thread->update(['last_message_at' => now()]);

        // Notify the other side. When the organiser writes, both the
        // speaker and their assistant need to know; when the speaker
        // side writes, the organiser does (and the other member of
        // the speaker side, so owner and assistant stay in sync).
        if ($thread->organiser_id === $user->id) {
            foreach ([$thread->speaker->user, $thread->speaker->assistant] as $recipient) {
                if ($recipient && $recipient->id !== $user->id) {
                    $this->notifyCoalesced($recipient, $thread, $message);
                }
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

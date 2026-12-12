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
 * about a booking). Text only. Sending is throttled in the
 * controller (10 messages per minute per user).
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
        $thread->update(['last_message_at' => now()]);

        // Notify the other side. When the organiser writes, both the
        // speaker and their assistant need to know; when the speaker
        // side writes, the organiser does (and the other member of
        // the speaker side, so owner and assistant stay in sync).
        if ($thread->organiser_id === $user->id) {
            foreach ([$thread->speaker->user, $thread->speaker->assistant] as $recipient) {
                if ($recipient && $recipient->id !== $user->id) {
                    \App\Support\SafeNotify::send($recipient, new ChatMessageNotification($thread, $message));
                }
            }
        } else {
            if ($thread->organiser && $thread->organiser->id !== $user->id) {
                \App\Support\SafeNotify::send($thread->organiser, new ChatMessageNotification($thread, $message));
            }
            foreach ([$thread->speaker->user, $thread->speaker->assistant] as $recipient) {
                if ($recipient && $recipient->id !== $user->id) {
                    \App\Support\SafeNotify::send($recipient, new ChatMessageNotification($thread, $message));
                }
            }
        }

        return $message;
    }
}

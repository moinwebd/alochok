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

        // Notify the other side.
        $other = $thread->organiser_id === $user->id
            ? $thread->speaker->user
            : $thread->organiser;
        if ($other && $other->id !== $user->id) {
            $other->notify(new ChatMessageNotification($thread, $message));
        }
        // The speaker's assistant also sees speaker-side chats.
        if ($thread->organiser_id !== $user->id && $thread->speaker->assistant) {
            $thread->speaker->assistant->notify(new ChatMessageNotification($thread, $message));
        }

        return $message;
    }
}

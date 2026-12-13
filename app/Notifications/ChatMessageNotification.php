<?php

namespace App\Notifications;

use App\Models\ChatMessage;
use App\Models\ChatThread;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ChatMessageNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ChatThread $thread, public ChatMessage $message) {}
    public function via($notifiable): array { return ['database']; }
    public function toArray($notifiable): array {
        return ['type' => 'chat_message', 'thread_id' => $this->thread->id,
            'from' => $this->message->user->name,
            'excerpt' => mb_substr($this->message->body, 0, 80)];
    }
}

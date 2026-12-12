<?php

namespace App\Notifications;

use App\Models\Speaker;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReverifyDueNotification extends Notification
{
    use Queueable;

    public function __construct(public Speaker $speaker) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return ['type' => 'reverify_due', 'speaker' => $this->speaker->name, 'speaker_id' => $this->speaker->id,
            'due' => $this->speaker->reverify_due_at?->toDateString()];
    }
}

<?php

namespace App\Notifications;

use App\Models\Speaker;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Yearly re-verification is due (admins + the speaker). Database
 * and mail, so it is seen even if nobody opens the panel. The
 * monthly dedupe lives in the ReverifyCheck command.
 */
class ReverifyDueNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Speaker $speaker) {}

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $due = $this->speaker->reverify_due_at?->format('d M Y') ?? '—';
        $url = $this->speaker->slug
            ? route('speakers.show', $this->speaker->slug)
            : url('/');

        return (new MailMessage)
            ->subject('পুনর্যাচাইয়ের সময় হয়েছে — আলোচক')
            ->line('একজন বক্তার বার্ষিক পুনর্যাচাইয়ের সময় হয়েছে।')
            ->line('বক্তার নাম: '.$this->speaker->name)
            ->line('পুনর্যাচাইয়ের তারিখ: '.$due)
            ->action('বক্তার প্রোফাইল দেখুন', $url);
    }

    public function toArray($notifiable): array
    {
        return ['type' => 'reverify_due', 'speaker' => $this->speaker->name, 'speaker_id' => $this->speaker->id,
            'due' => $this->speaker->reverify_due_at?->toDateString()];
    }
}

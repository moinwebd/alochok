<?php

namespace App\Notifications;

use App\Models\WaitlistEntry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WaitlistOfferedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public WaitlistEntry $entry) {}
    public function via($notifiable): array { return ['database', 'mail']; }
    public function toMail($notifiable): MailMessage {
        return (new MailMessage)
            ->subject('আপনার পছন্দের তারিখ ফাঁকা হয়েছে — '.$this->entry->date->format('d M Y'))
            ->line('বক্তা: '.$this->entry->speaker->name)
            ->line('২৪ ঘণ্টার মধ্যে বুকিং নিশ্চিত করুন, নইলে পরের জন সুযোগ পাবেন।')
            ->action('সুযোগটি নিন', route('organiser.dashboard'));
    }
    public function toArray($notifiable): array {
        return ['type' => 'waitlist_offered', 'speaker' => $this->entry->speaker->name,
            'speaker_id' => $this->entry->speaker_id, 'entry_id' => $this->entry->id,
            'date' => $this->entry->date->toDateString()];
    }
}

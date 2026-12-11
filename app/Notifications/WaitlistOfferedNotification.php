<?php

namespace App\Notifications;

use App\Models\WaitlistEntry;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WaitlistOfferedNotification extends Notification
{
    use Queueable;

    public function __construct(public WaitlistEntry $entry) {}
    public function via($notifiable): array { return ['database', 'mail']; }
    public function toMail($notifiable): MailMessage {
        return (new MailMessage)
            ->subject('আপনার পছন্দের তারিখ ফাঁকা হয়েছে — '.$this->entry->date->format('d M Y'))
            ->line('বক্তা: '.$this->entry->speaker->name)
            ->line('২৪ ঘণ্টার মধ্যে বুকিং নিশ্চিত করুন, নইলে পরের জন সুযোগ পাবেন।')
            ->action('বুকিং করুন', url('/bokta/'.$this->entry->speaker->slug));
    }
    public function toArray($notifiable): array {
        return ['type' => 'waitlist_offered', 'speaker' => $this->entry->speaker->name,
            'date' => $this->entry->date->toDateString()];
    }
}

<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingRequestedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking) {}
    public function via($notifiable): array { return ['database', 'mail']; }
    public function toMail($notifiable): MailMessage {
        return (new MailMessage)
            ->subject('নতুন বুকিং অনুরোধ — '.$this->booking->speaker->name)
            ->line('তারিখ: '.$this->booking->date->format('d M Y').' — জেলা: '.($this->booking->district ?? '—'))
            ->line('৭২ ঘণ্টার মধ্যে সাড়া দিন, নইলে তারিখটি ছেড়ে দেওয়া হবে।')
            ->action('অনুরোধ দেখুন', url('/bokta/dashboard'));
    }
    public function toArray($notifiable): array {
        return ['type' => 'booking_requested', 'booking_id' => $this->booking->id,
            'speaker' => $this->booking->speaker->name, 'date' => $this->booking->date->toDateString()];
    }
}

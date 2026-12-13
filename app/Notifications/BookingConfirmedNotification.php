<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingConfirmedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking) {}
    public function via($notifiable): array { return ['database', 'mail']; }
    public function toMail($notifiable): MailMessage {
        return (new MailMessage)
            ->subject('বুকিং নিশ্চিত হয়েছে — '.$this->booking->date->format('d M Y'))
            ->line('বক্তা: '.$this->booking->speaker->name)
            ->line('তারিখ: '.$this->booking->date->format('d M Y').' — জেলা: '.($this->booking->district ?? '—'))
            ->action('বুকিং দেখুন', url('/ayojok/dashboard'));
    }
    public function toArray($notifiable): array {
        return ['type' => 'booking_confirmed', 'booking_id' => $this->booking->id,
            'speaker' => $this->booking->speaker->name, 'date' => $this->booking->date->toDateString()];
    }
}

<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingCancelledNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking, public ?string $reason = null) {}
    public function via($notifiable): array { return ['database', 'mail']; }
    public function toMail($notifiable): MailMessage {
        return (new MailMessage)
            ->subject('বুকিং বাতিল হয়েছে — '.$this->booking->date->format('d M Y'))
            ->line('বক্তা: '.$this->booking->speaker->name)
            ->line($this->reason ? 'কারণ: '.$this->reason : 'কোনো কারণ দেওয়া হয়নি।');
    }
    public function toArray($notifiable): array {
        return ['type' => 'booking_cancelled', 'booking_id' => $this->booking->id,
            'speaker' => $this->booking->speaker->name, 'date' => $this->booking->date->toDateString(),
            'reason' => $this->reason];
    }
}

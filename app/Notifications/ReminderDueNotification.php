<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReminderDueNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking, public string $kind) {}
    public function via($notifiable): array { return ['database', 'mail']; }
    public function toMail($notifiable): MailMessage {
        $label = match ($this->kind) {
            'confirmed' => 'বুকিং নিশ্চিত হয়েছে',
            '30d' => 'অনুষ্ঠানের ৩০ দিন বাকি',
            '7d' => 'অনুষ্ঠানের ৭ দিন বাকি',
            '1d' => 'আগামীকাল অনুষ্ঠান',
            'morning' => 'আজ অনুষ্ঠান',
            default => 'অনুষ্ঠানের রিমাইন্ডার',
        };
        return (new MailMessage)
            ->subject($label.' — '.$this->booking->date->format('d M Y'))
            ->line('বক্তা: '.$this->booking->speaker->name)
            ->line('তারিখ: '.$this->booking->date->format('d M Y').' — জেলা: '.($this->booking->district ?? '—').' — স্থান: '.($this->booking->venue ?? '—'))
            ->action('বুকিং দেখুন', route('bookings.show', $this->booking->id));
    }
    public function toArray($notifiable): array {
        return ['type' => 'reminder', 'kind' => $this->kind, 'booking_id' => $this->booking->id,
            'speaker' => $this->booking->speaker->name, 'date' => $this->booking->date->toDateString()];
    }
}

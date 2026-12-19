<?php

namespace App\Notifications;

use App\Models\VerificationApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells every admin a new speaker verification application has
 * arrived, so it does not sit unseen until someone opens the
 * panel (Moin, 19 Dec 2026). No NID or phone details in the mail —
 * documents stay behind the admin login.
 */
class NewApplicationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public VerificationApplication $application) {}

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $speaker = $this->application->speaker;

        return (new MailMessage)
            ->subject('আলোচক — নতুন বক্তা আবেদন')
            ->line('নতুন একজন বক্তা যাচাইয়ের আবেদন জমা দিয়েছেন।')
            ->line('বক্তার নাম: '.$speaker->name)
            ->line('জেলা: '.($speaker->district?->name ?? '—'))
            ->line('আবেদনের সময়: '.$this->application->created_at->format('d M Y, h:i A'))
            ->action('অ্যাডমিন প্যানেলে আবেদন দেখুন', route('admin.verification.show', $this->application));
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'new_application',
            'speaker' => $this->application->speaker->name,
            'url' => route('admin.verification.show', $this->application),
        ];
    }
}

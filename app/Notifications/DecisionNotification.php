<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Small generic notice for admin decisions and lifecycle events that
 * previously happened silently: premium/payment/review decisions,
 * report outcomes, hold expiry.
 */
class DecisionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $type,
        public string $title,
        public string $body,
        public ?string $url = null,
        public array $extra = [],
    ) {}

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->title.' — আলোচক')->line($this->body);
        if ($this->url) {
            $mail->action('দেখুন', $this->url);
        }

        return $mail;
    }

    public function toArray($notifiable): array
    {
        return array_merge([
            'type' => $this->type,
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
        ], $this->extra);
    }
}

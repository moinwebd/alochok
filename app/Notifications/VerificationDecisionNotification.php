<?php

namespace App\Notifications;

use App\Models\VerificationApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VerificationDecisionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public VerificationApplication $application, public bool $approved) {}
    public function via($notifiable): array { return ['database', 'mail']; }
    public function toMail($notifiable): MailMessage {
        $msg = (new MailMessage);
        if ($this->approved) {
            return $msg->subject('আপনার প্রোফাইল যাচাই হয়েছে — আলোচক')
                ->line('অভিনন্দন! আপনার প্রোফাইলটি যাচাই করা হয়েছে এবং প্রকাশিত হয়েছে।')
                ->action('প্রোফাইল দেখুন', url('/bokta/'.$this->application->speaker->slug));
        }
        return $msg->subject('আপনার যাচাই আবেদন বাতিল হয়েছে — আলোচক')
            ->line('কারণ: '.($this->application->rejection_reason ?? '—'))
            ->line('তথ্য ঠিক করে আবার আবেদন করতে পারেন।');
    }
    public function toArray($notifiable): array {
        return ['type' => 'verification_'.($this->approved ? 'approved' : 'rejected'),
            'speaker' => $this->application->speaker->name,
            'reason' => $this->approved ? null : $this->application->rejection_reason,
            'url' => route('speaker.dashboard')];
    }
}

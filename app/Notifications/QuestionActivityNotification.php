<?php

namespace App\Notifications;

use App\Models\Question;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Question lifecycle notices: asked (to the speaker), answered /
 * published / rejected (to the asker). Without these the Q&A flow
 * was a black hole — nobody learned anything had happened.
 */
class QuestionActivityNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Question $question,
        public string $event, // asked | answered | published | rejected
    ) {}

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $speaker = $this->question->speaker->name;

        return match ($this->event) {
            'asked' => (new MailMessage)
                ->subject('আপনাকে একটি প্রশ্ন করা হয়েছে — আলোচক')
                ->line('একজন দর্শক আপনার প্রোফাইলে প্রশ্ন করেছেন।')
                ->line('প্রশ্ন: '.$this->question->question)
                ->action('উত্তর দিন', route('speaker.dashboard')),
            'answered' => (new MailMessage)
                ->subject('আপনার প্রশ্নের উত্তর এসেছে — আলোচক')
                ->line($speaker.' আপনার প্রশ্নের উত্তর দিয়েছেন।')
                ->action('উত্তর দেখুন', route('organiser.dashboard')),
            'published' => (new MailMessage)
                ->subject('আপনার প্রশ্নোত্তর প্রকাশিত হয়েছে — আলোচক')
                ->line($speaker.'-এর প্রোফাইলে আপনার প্রশ্ন ও উত্তর প্রকাশিত হয়েছে।')
                // Organiser dashboard, not the public profile: the
                // stored mail URL must keep working even if the
                // profile is later unpublished.
                ->action('উত্তর দেখুন', route('organiser.dashboard')),
            default => (new MailMessage)
                ->subject('আপনার প্রশ্নটি প্রকাশ করা হয়নি — আলোচক')
                ->line('আপনার প্রশ্নটি যাচাইয়ের পর প্রকাশ করা হয়নি।'),
        };
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'question_'.$this->event,
            'speaker' => $this->question->speaker->name,
            'speaker_id' => $this->question->speaker_id,
            'question_id' => $this->question->id,
        ];
    }
}

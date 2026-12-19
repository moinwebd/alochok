<?php

namespace App\Notifications;

use App\Models\ChatMessage;
use App\Models\ChatThread;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ChatMessageNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ChatThread $thread, public ChatMessage $message) {}

    /**
     * Database + mail. ChatService coalesces bursts: while an unread
     * chat notification for this thread exists, further messages only
     * update it, so the recipient gets at most one email per unread
     * conversation instead of one per message.
     */
    public function via($notifiable): array { return ['database', 'mail']; }

    public function toMail($notifiable): MailMessage {
        return (new MailMessage)
            ->subject('আলোচক — নতুন বার্তা: '.$this->message->user->name)
            ->line($this->message->user->name.' আপনাকে আলোচকে বার্তা পাঠিয়েছেন:')
            ->line('“'.mb_substr($this->message->body, 0, 120).'”')
            ->action('বার্তা দেখুন', route('chat.show', $this->thread))
            ->line('একই ব্যক্তির পরের বার্তাগুলোর জন্য আলাদা ইমেইল যাবে না — বাকি চ্যাট আপনার প্রোফাইলে করুন।')
            ->line('মোবাইলে [alochok.com](https://alochok.com) খুলে ব্রাউজারের মেনু থেকে ‘হোম স্ক্রিনে যোগ করুন / অ্যাপ ইনস্টল করুন’ চাপলেই অ্যাপের মতো ব্যবহার করা যাবে।');
    }

    public function toArray($notifiable): array {
        return ['type' => 'chat_message', 'thread_id' => $this->thread->id,
            'from' => $this->message->user->name,
            'excerpt' => mb_substr($this->message->body, 0, 80)];
    }
}

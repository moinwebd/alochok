<?php

namespace Tests\Feature;

use App\Notifications\ChatMessageNotification;
use App\Services\ChatService;

class ChatMessageEmailTest extends AlochokTestCase
{
    public function test_chat_notification_goes_by_email_with_sender_excerpt_and_link(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $thread = app(ChatService::class)->threadFor($speaker, $organiser);
        $message = app(ChatService::class)->send($thread, $organiser, 'আসসালামু আলাইকুম, মাহফিলের তারিখ নিয়ে কথা বলতে চাই।');

        $notification = new ChatMessageNotification($thread, $message);
        $this->assertSame(['database', 'mail'], $notification->via($speaker->user));

        $mail = $notification->toMail($speaker->user);
        $this->assertStringContainsString($organiser->name, $mail->subject);
        $body = implode("\n", $mail->introLines);
        $this->assertStringContainsString('মাহফিলের তারিখ', $body);
        $this->assertSame(route('chat.show', $thread), $mail->actionUrl);
        // No phone number in the email.
        $this->assertStringNotContainsString('01', $body);
        // Short warning + PWA install instruction after the button.
        $outro = implode("\n", $mail->outroLines);
        $this->assertStringContainsString('একই ব্যক্তির পরের বার্তাগুলোর জন্য আলাদা ইমেইল যাবে না', $outro);
        $this->assertStringContainsString('বাকি চ্যাট আপনার প্রোফাইলে করুন', $outro);
        $this->assertStringContainsString('https://alochok.com', $outro);
        $this->assertStringContainsString('হোম স্ক্রিনে যোগ করুন', $outro);
    }

    public function test_burst_of_messages_emails_once_until_read(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $thread = app(ChatService::class)->threadFor($speaker, $organiser);
        $chat = app(ChatService::class);

        // Three rapid messages: one notification (hence one email),
        // coalesced with a count, not three.
        $chat->send($thread, $organiser, 'প্রথম বার্তা');
        $chat->send($thread, $organiser, 'দ্বিতীয় বার্তা');
        $chat->send($thread, $organiser, 'তৃতীয় বার্তা');

        $unread = $speaker->user->unreadNotifications()->get()
            ->filter(fn ($n) => ($n->data['type'] ?? null) === 'chat_message');
        $this->assertCount(1, $unread);
        $this->assertSame(3, $unread->first()->data['count']);

        // After reading, the next message notifies (and emails) again.
        $speaker->user->unreadNotifications->markAsRead();
        $chat->send($thread, $organiser, 'আরেকটি বার্তা');
        $unread = $speaker->user->fresh()->unreadNotifications()->get()
            ->filter(fn ($n) => ($n->data['type'] ?? null) === 'chat_message');
        $this->assertCount(1, $unread);
    }

    public function test_speaker_reply_emails_the_organiser_too(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $thread = app(ChatService::class)->threadFor($speaker, $organiser);

        app(ChatService::class)->send($thread, $speaker->user, 'ওয়ালাইকুমুস সালাম');

        $unread = $organiser->unreadNotifications()->get()
            ->filter(fn ($n) => ($n->data['type'] ?? null) === 'chat_message');
        $this->assertCount(1, $unread);
    }
}

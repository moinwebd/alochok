<?php

namespace Tests\Feature;

use App\Models\ChatThread;
use App\Services\ChatService;

class ChatAccessTest extends AlochokTestCase
{
    public function test_only_participants_and_admin_can_open_a_thread(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $stranger = $this->organiser();
        $thread = app(ChatService::class)->threadFor($speaker, $organiser);

        // Guest first: actingAs() persists within a test, so the
        // unauthenticated check must come before any login.
        $this->get(route('chat.show', $thread))->assertRedirect(route('login'));
        $this->actingAs($organiser)->get(route('chat.show', $thread))->assertOk();
        $this->actingAs($stranger)->get(route('chat.show', $thread))->assertForbidden();
        $this->actingAs($this->admin())->get(route('chat.show', $thread))->assertOk();
    }

    public function test_sending_a_message_notifies_and_throttles(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $thread = app(ChatService::class)->threadFor($speaker, $organiser);

        $response = $this->actingAs($organiser)->post(route('chat.store', $thread), ['body' => 'আসসালামু আলাইকুম']);
        $response->assertRedirect();
        $this->assertSame(1, $thread->messages()->count());
        $this->assertDatabaseHas('notifications', ['type' => \App\Notifications\ChatMessageNotification::class]);

        // 10 messages per minute: the 11th rapid message is throttled.
        for ($i = 0; $i < 9; $i++) {
            $this->actingAs($organiser)->post(route('chat.store', $thread), ['body' => "বার্তা $i"]);
        }
        $response = $this->actingAs($organiser)->post(route('chat.store', $thread), ['body' => 'আরেকটি']);
        $response->assertStatus(429);
    }
}

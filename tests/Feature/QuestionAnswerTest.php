<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Question;

class QuestionAnswerTest extends AlochokTestCase
{
    public function test_question_needs_answer_and_speaker_consent_before_publish(): void
    {
        $speaker = $this->publishedSpeaker();
        $asker = $this->organiser();
        $admin = $this->admin();

        // Visitor asks.
        $this->actingAs($asker)->post(route('questions.store', $speaker->slug), [
            'question' => 'মাহফিলে কতক্ষণ আলোচনা করেন?',
        ]);
        $question = Question::first();
        $this->assertSame('pending', $question->status);
        $this->get(route('speakers.show', $speaker->slug))->assertDontSee('মাহফিলে কতক্ষণ');

        // Speaker answers WITHOUT consent: admin cannot publish.
        $this->actingAs($speaker->user)->post(route('questions.answer', $question), [
            'answer' => 'সাধারণত দেড় ঘণ্টা।',
        ]);
        $this->assertSame('answered', $question->fresh()->status);
        $this->assertFalse($question->fresh()->speaker_consent);

        $this->actingAs($admin)->post(route('admin.questions.publish', $question))
            ->assertRedirect()->assertSessionHasErrors('question');
        $this->assertSame('answered', $question->fresh()->status);

        // Speaker consents: admin publishes, and it shows publicly.
        $this->actingAs($speaker->user)->post(route('questions.consent', $question), [
            'speaker_consent' => 1,
        ]);
        $this->assertTrue($question->fresh()->speaker_consent);

        $this->actingAs($admin)->post(route('admin.questions.publish', $question))
            ->assertRedirect();
        $this->assertSame('published', $question->fresh()->status);
        $this->get(route('speakers.show', $speaker->slug))
            ->assertSee('মাহফিলে কতক্ষণ')
            ->assertSee('সাধারণত দেড় ঘণ্টা।');
    }

    public function test_withdrawing_consent_unpublishes_the_answer(): void
    {
        $speaker = $this->publishedSpeaker();
        $question = Question::create([
            'speaker_id' => $speaker->id,
            'asker_id' => $this->organiser()->id,
            'question' => 'প্রশ্ন?',
            'answer' => 'উত্তর।',
            'answered_by' => $speaker->user_id,
            'status' => 'published',
            'speaker_consent' => true,
            'published_at' => now(),
        ]);

        $this->actingAs($speaker->user)->post(route('questions.consent', $question), [
            'speaker_consent' => 0,
        ]);

        $this->assertSame('answered', $question->fresh()->status);
        $this->get(route('speakers.show', $speaker->slug))->assertDontSee('উত্তর।');
    }

    public function test_admin_can_turn_published_answer_into_blog_post(): void
    {
        $speaker = $this->publishedSpeaker();
        $admin = $this->admin();
        $question = Question::create([
            'speaker_id' => $speaker->id,
            'asker_id' => $this->organiser()->id,
            'question' => 'ব্লগের প্রশ্ন?',
            'answer' => 'ব্লগের উত্তর।',
            'answered_by' => $speaker->user_id,
            'status' => 'published',
            'speaker_consent' => true,
            'published_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('admin.questions.to_blog', $question))
            ->assertRedirect();

        $post = BlogPost::where('question_id', $question->id)->first();
        $this->assertNotNull($post);
        $this->assertSame('published', $post->status);
        $this->assertStringContainsString('ব্লগের উত্তর।', $post->body);
        $this->get(route('blog.show', $post->slug))->assertOk();
    }

    public function test_question_html_is_escaped_when_turned_into_blog_post(): void
    {
        // The question is visitor-written plain text: HTML in it
        // must never become live markup/link in the blog body
        // (which the article page renders as sanitized HTML).
        $speaker = $this->publishedSpeaker();
        $admin = $this->admin();
        $question = Question::create([
            'speaker_id' => $speaker->id,
            'asker_id' => $this->organiser()->id,
            'question' => 'দেখুন <a href="https://evil.example/phish">এখানে ক্লিক করুন</a> আর <strong>জোর</strong>?',
            'answer' => 'উত্তর <a href="https://evil.example/answer">লিংক</a>।',
            'answered_by' => $speaker->user_id,
            'status' => 'published',
            'speaker_consent' => true,
            'published_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('admin.questions.to_blog', $question))
            ->assertRedirect();

        $post = BlogPost::where('question_id', $question->id)->first();
        $this->assertNotNull($post);
        $this->assertStringNotContainsString('<a href="https://evil.example', $post->body);
        $this->assertStringNotContainsString('<strong>জোর</strong>', $post->body);
        $this->assertStringContainsString('&lt;a href=&quot;https://evil.example/phish&quot;&gt;', $post->body);

        // Public page shows the literal text, never a live link.
        $this->get(route('blog.show', $post->slug))
            ->assertOk()
            ->assertDontSee('<a href="https://evil.example/phish"', false)
            ->assertDontSee('<a href="https://evil.example/answer"', false)
            ->assertSee('&lt;a href=', false);
    }

    public function test_stranger_cannot_answer_someone_elses_question(): void
    {
        $speaker = $this->publishedSpeaker();
        $question = Question::create([
            'speaker_id' => $speaker->id,
            'asker_id' => $this->organiser()->id,
            'question' => 'প্রশ্ন?',
        ]);

        $this->actingAs($this->organiser())->post(route('questions.answer', $question), [
            'answer' => 'ভুয়া উত্তর।',
        ])->assertForbidden();
        $this->assertNull($question->fresh()->answer);
    }
}

<?php

namespace Tests\Feature;

use App\Mail\ContactMessageMail;
use App\Models\ContactMessage;
use App\Support\SpamGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Rich contact page (17 Dec 2026): hero, email/Facebook cards,
 * quick links, topic list and a subject field on the form.
 */
class ContactPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_page_shows_cards_topics_and_quick_links(): void
    {
        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('support@alochok.com')
            ->assertSee('admin@alochok.com')
            ->assertSee('facebook.com/alochok.bd')
            ->assertSee('কী বিষয়ে যোগাযোগ করবেন')
            ->assertSee('ভুয়া প্রোফাইল / প্রতারণার অভিযোগ')
            ->assertSee(route('speakers.index'))
            ->assertSee(route('applications.create'))
            ->assertSee(route('how_verification_works'))
            ->assertSee(route('blog.index'))
            ->assertSee('name="subject"', false);
    }

    public function test_contact_message_stores_subject_and_queues_mail(): void
    {
        Mail::fake();

        $this->post(route('contact.store'), [
            'name' => 'দর্শক', 'email' => 'visitor@test.local',
            'subject' => 'fraud', 'message' => 'ভুয়া পেজের অভিযোগ', 'website' => '',
            'form_started_at' => SpamGuard::timestampField(now()->subSeconds(10)->timestamp),
        ])->assertSessionHas('status');

        $message = ContactMessage::sole();
        $this->assertSame('fraud', $message->subject);
        $this->assertSame('ভুয়া প্রোফাইল / প্রতারণার অভিযোগ', $message->subjectLabel());
        Mail::assertQueued(ContactMessageMail::class);
    }

    public function test_contact_subject_is_required_and_must_be_known(): void
    {
        $this->post(route('contact.store'), [
            'name' => 'দর্শক', 'email' => 'visitor@test.local', 'message' => 'হ্যালো',
        ])->assertSessionHasErrors('subject');

        $this->post(route('contact.store'), [
            'name' => 'দর্শক', 'email' => 'visitor@test.local',
            'subject' => 'bogus', 'message' => 'হ্যালো',
        ])->assertSessionHasErrors('subject');

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_contact_mail_subject_line_carries_the_topic(): void
    {
        $message = ContactMessage::create([
            'name' => 'দর্শক', 'email' => 'visitor@test.local',
            'subject' => 'booking', 'message' => 'তারিখ নিয়ে প্রশ্ন',
        ]);

        $mail = new ContactMessageMail($message);
        $this->assertSame('আলোচক — যোগাযোগ ফরম: বুকিং সংক্রান্ত', $mail->envelope()->subject);
        $this->assertStringContainsString('বিষয়: বুকিং সংক্রান্ত', $mail->content()->htmlString);
    }

    /**
     * Anti-spam (19 Dec 2026): a bot posted "Dear http://…
     * Administrator" through this form. Links, known spam phrases
     * and instant submissions must be rejected, while a genuine
     * Bengali message still goes through (covered above).
     */
    private function humanTimestamp(): string
    {
        return SpamGuard::timestampField(now()->subSeconds(10)->timestamp);
    }

    public function test_contact_rejects_links_in_name_or_message(): void
    {
        // The exact shape of the 19 Dec spam.
        $this->post(route('contact.store'), [
            'name' => 'Dear http://alochok.com/fekal0911 Administrator',
            'email' => 'pirduhina96@gmail.com', 'subject' => 'technical',
            'message' => 'Dear http://alochok.com/fekal0911 Administrator',
            'form_started_at' => $this->humanTimestamp(),
        ])->assertSessionHasErrors('message');

        $this->post(route('contact.store'), [
            'name' => 'দর্শক', 'email' => 'visitor@test.local', 'subject' => 'other',
            'message' => 'আমার সাইট www.spam-example.com দেখুন',
            'form_started_at' => $this->humanTimestamp(),
        ])->assertSessionHasErrors('message');

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_contact_rejects_known_spam_phrases(): void
    {
        $this->post(route('contact.store'), [
            'name' => 'Marketer', 'email' => 'seo@test.local', 'subject' => 'other',
            'message' => 'We offer the best SEO service and backlink packages',
            'form_started_at' => $this->humanTimestamp(),
        ])->assertSessionHasErrors('message');

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_contact_rejects_instant_or_missing_timestamp(): void
    {
        // Submitted the same second the form rendered: a bot.
        $this->post(route('contact.store'), [
            'name' => 'দর্শক', 'email' => 'visitor@test.local', 'subject' => 'other',
            'message' => 'আসসালামু আলাইকুম',
            'form_started_at' => SpamGuard::timestampField(),
        ])->assertSessionHasErrors('message');

        // No timestamp at all (direct POST, form never loaded).
        $this->post(route('contact.store'), [
            'name' => 'দর্শক', 'email' => 'visitor@test.local', 'subject' => 'other',
            'message' => 'আসসালামু আলাইকুম',
        ])->assertSessionHasErrors('message');

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_contact_rate_limit_is_three_per_ten_minutes(): void
    {
        Mail::fake();

        foreach (range(1, 3) as $i) {
            $this->post(route('contact.store'), [
                'name' => 'দর্শক', 'email' => "visitor{$i}@test.local", 'subject' => 'other',
                'message' => 'আসসালামু আলাইকুম',
                'form_started_at' => $this->humanTimestamp(),
            ])->assertSessionHas('status');
        }

        $this->post(route('contact.store'), [
            'name' => 'দর্শক', 'email' => 'visitor4@test.local', 'subject' => 'other',
            'message' => 'আসসালামু আলাইকুম',
            'form_started_at' => $this->humanTimestamp(),
        ])->assertTooManyRequests();

        $this->assertSame(3, ContactMessage::count());
    }
}

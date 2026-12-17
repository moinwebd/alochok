<?php

namespace Tests\Feature;

use App\Mail\ContactMessageMail;
use App\Models\ContactMessage;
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
}

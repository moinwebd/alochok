<?php

namespace Tests\Feature;

use App\Models\Speaker;
use Illuminate\Support\Facades\Blade;

/**
 * Verification & Trust Center page + verified-badge info tooltip.
 *
 * Honesty rules under test: only the three real application
 * statuses are explained, no invented processing time, documents
 * are requested (never claimed mandatory, never shown publicly),
 * and the badge + info icon render only for genuinely verified
 * speakers.
 */
class VerificationTrustCenterTest extends AlochokTestCase
{
    public function test_verification_page_renders_all_sections_with_faithful_copy(): void
    {
        $response = $this->get(route('how_verification_works'));

        $response->assertOk()
            // Hero
            ->assertSee('বিশ্বাসযোগ্য পরিচয়ের জন্য আমাদের যাচাই প্রক্রিয়া।')
            ->assertSee('প্রয়োজনীয় তথ্য নিশ্চিত না হওয়া পর্যন্ত প্রোফাইল প্রকাশ করা হয় না।')
            // The actual four steps
            ->assertSee('আবেদন ও নথি')
            ->assertSee('ভিডিও কলে পরিচয় মেলানো')
            ->assertSee('প্রতিষ্ঠান ও রেফারেন্স')
            ->assertSee('অফিসিয়াল পেজ মেলানো')
            // Documents checklist + privacy note
            ->assertSee('যাচাইয়ের জন্য কী প্রয়োজন?')
            ->assertSee('জমা দেওয়া ব্যক্তিগত নথি প্রকাশ্য প্রোফাইলে প্রদর্শন করা হয় না।')
            // Existing rules preserved
            ->assertSee('আরও নিয়ম')
            ->assertSee('বছরে একবার পুনঃযাচাই')
            ->assertSee('যা যাচাই হয়নি, তা যাচাই হয়েছে বলে দাবি করা হয় না।')
            ->assertSee('ভুয়া তথ্য প্রমাণিত হলে প্রোফাইল স্থায়ীভাবে বাতিল।')
            // What verification means / does not guarantee
            ->assertSee('আমরা যা যাচাই করি')
            ->assertSee('যা নিশ্চয়তা দিই না')
            ->assertSee('যাচাইকৃত ব্যাজ পরিচয় যাচাইয়ের নির্দেশক; এটি বক্তার প্রতিটি বক্তব্য বা মতামতের অনুমোদন নয়।')
            // FAQ + final CTA
            ->assertSee('যাচাইকৃত ব্যাজের অর্থ কী?')
            ->assertSee('আপনার পরিচয় যাচাই করাতে চান?')
            ->assertSee('FAQPage', false);
    }

    public function test_only_real_application_statuses_are_explained(): void
    {
        $response = $this->get(route('how_verification_works'));

        $response->assertOk()
            ->assertSee('অপেক্ষমাণ')
            ->assertSee('অনুমোদিত')
            ->assertSee('বাতিল')
            // Statuses that do not exist in the workflow must not
            // be presented as if they do.
            ->assertDontSee('পর্যালোচনাধীন')
            ->assertDontSee('অতিরিক্ত তথ্য প্রয়োজন');
    }

    public function test_no_invented_processing_time_or_mandatory_document_claim(): void
    {
        $response = $this->get(route('how_verification_works'));

        $response->assertOk()
            ->assertSee('নির্দিষ্ট সময়ের প্রতিশ্রুতি দেওয়া হয় না।')
            ->assertDontSee('কার্যদিবস')
            ->assertDontSee('৩ দিন')
            ->assertDontSee('৭ দিন')
            // NID upload is mandatory in the real application
            // form (Moin, 15 Dec 2026); the certificate stays
            // optional, so the page must say exactly that.
            ->assertSee('এনআইডি / পরিচয়পত্রের ছবি দেওয়া বাধ্যতামূলক')
            ->assertSee('সার্টিফিকেটের ছবি ঐচ্ছিক');
    }

    public function test_cta_links_resolve_for_guest_and_speaker(): void
    {
        // Guests register first; the application form needs a
        // speaker account.
        $this->get(route('how_verification_works'))
            ->assertOk()
            ->assertSee(route('register'), false)
            ->assertSee(route('speakers.index'), false);

        // A logged-in speaker goes straight to the application.
        $this->actingAs($this->speakerUser())
            ->get(route('how_verification_works'))
            ->assertOk()
            ->assertSee(route('applications.create'), false);
    }

    public function test_report_guidance_points_at_existing_functionality(): void
    {
        // There is no standalone report page: reporting happens on
        // the speaker's profile, so the CTA leads to the directory
        // (and contact), never to a fake report workflow.
        $this->get(route('how_verification_works'))
            ->assertOk()
            ->assertSee('বক্তার প্রোফাইলে গিয়ে রিপোর্ট করুন')
            ->assertSee(route('contact'), false);
    }

    public function test_badge_component_shows_info_icon_only_when_verified(): void
    {
        $verified = $this->publishedSpeaker();
        $unverified = $this->publishedSpeaker([
            'verified' => false,
            'verified_at' => null,
            'status' => 'draft',
        ]);

        $verifiedHtml = Blade::render('<x-verified-badge :speaker="$speaker" />', ['speaker' => $verified]);
        $this->assertStringContainsString('যাচাইকৃত', $verifiedHtml);
        $this->assertStringContainsString('data-verified-info', $verifiedHtml);
        $this->assertStringContainsString('aria-label="যাচাইকৃত ব্যাজের অর্থ জানুন"', $verifiedHtml);

        $unverifiedHtml = Blade::render('<x-verified-badge :speaker="$speaker" />', ['speaker' => $unverified]);
        $this->assertStringContainsString('যাচাই হয়নি', $unverifiedHtml);
        $this->assertStringNotContainsString('data-verified-info', $unverifiedHtml);
    }

    public function test_info_icon_and_popover_appear_on_card_profile_and_homepage(): void
    {
        $speaker = $this->publishedSpeaker();

        foreach ([route('speakers.index'), route('speakers.show', $speaker->slug), route('home')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('data-verified-info', false)
                // Shared popover content ships once per page.
                ->assertSee('যাচাইকৃত বক্তা বলতে কী বোঝায়?')
                ->assertSee('এটি বক্তার প্রতিটি বক্তব্য, মতামত, আচরণ বা সেবার মানের নিশ্চয়তা নয়।')
                ->assertSee(route('how_verification_works'), false);
        }
    }

    public function test_sample_speaker_keeps_sample_marker_beside_badge(): void
    {
        $sample = $this->publishedSpeaker(['is_sample' => true, 'name' => 'নমুনা বক্তা ০১']);

        $this->get(route('speakers.index'))
            ->assertOk()
            ->assertSee('নমুনা তথ্য — আসল বক্তা নন')
            ->assertSee('data-verified-info', false);
    }

    public function test_info_icon_on_speaker_dashboard_and_booking_detail(): void
    {
        $speaker = $this->publishedSpeaker();
        $booking = $this->confirmedBooking($speaker);

        $this->actingAs($speaker->user)
            ->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('যাচাইকৃত প্রোফাইল')
            ->assertSee('data-verified-info', false);

        $this->actingAs($booking->organiser)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('data-verified-info', false);
    }

    public function test_unverified_speaker_dashboard_has_no_info_icon(): void
    {
        $owner = $this->speakerUser();
        Speaker::create([
            'user_id' => $owner->id,
            'name' => 'অযাচাইকৃত বক্তা',
            'slug' => 'unverified-'.uniqid(),
            'topics' => ['tafsir'],
            'fee_type' => 'negotiable',
            'verified' => false,
            'status' => 'draft',
        ]);

        $this->actingAs($owner)
            ->get(route('speaker.dashboard'))
            ->assertOk()
            // Get-started state: application still outstanding, and
            // no verified badge / info icon anywhere in the shell.
            ->assertSee('আবেদন বাকি')
            ->assertDontSee('data-verified-info', false);
    }
}

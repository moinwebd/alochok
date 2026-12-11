<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Speaker;
use App\Services\CalendarService;

class ReviewPrivacyTest extends AlochokTestCase
{
    public function test_public_profile_never_leaks_phone_or_documents(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $organiser->update(['phone' => '01999999999']);

        $booking = app(CalendarService::class)->requestBooking($speaker, $organiser, [
            'date' => now()->addDays(30)->toDateString(),
            'contact_phone' => '01999999999',
        ]);

        $response = $this->get(route('speakers.show', $speaker->slug));
        $response->assertOk();
        $response->assertDontSee('01999999999');
        $response->assertDontSee('nid_document');
        $response->assertDontSee('certificate_document');
        $response->assertDontSee('NID');
    }

    public function test_review_only_after_completed_booking_and_only_once(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $calendar = app(CalendarService::class);
        $booking = $calendar->requestBooking($speaker, $organiser, ['date' => now()->addDays(30)->toDateString()]);
        $calendar->confirmBooking($booking, $this->admin());

        // Not completed yet: review is forbidden.
        $response = $this->actingAs($organiser)->post(route('reviews.store', $booking), ['rating' => 5]);
        $response->assertForbidden();

        $booking->update(['status' => 'completed']);
        $response = $this->actingAs($organiser)->post(route('reviews.store', $booking), ['rating' => 5, 'body' => 'খুব ভালো।']);
        $response->assertRedirect();
        $this->assertSame('pending', $booking->fresh()->review->status); // moderated, not public yet

        // Second review on the same booking is forbidden.
        $response = $this->actingAs($organiser)->post(route('reviews.store', $booking), ['rating' => 4]);
        $response->assertForbidden();
    }

    public function test_sitemap_lists_published_speakers_only(): void
    {
        $visible = $this->publishedSpeaker(['slug' => 'visible-speaker']);
        $hidden = $this->publishedSpeaker(['slug' => 'hidden-speaker', 'status' => 'draft', 'verified' => false]);

        $response = $this->get(route('sitemap'));
        $response->assertOk();
        $response->assertSee(route('speakers.show', $visible->slug));
        $response->assertDontSee(route('speakers.show', $hidden->slug));
    }

    public function test_free_on_date_excludes_booked_speakers(): void
    {
        $busy = $this->publishedSpeaker(['slug' => 'busy-speaker', 'name' => 'ব্যস্ত বক্তা', 'name_en' => 'Busy Speaker']);
        $free = $this->publishedSpeaker(['slug' => 'free-speaker', 'name' => 'ফাঁকা বক্তা', 'name_en' => 'Free Speaker']);
        $date = now()->addDays(15)->toDateString();
        app(CalendarService::class)->requestBooking($busy, $this->organiser(), ['date' => $date]);

        $response = $this->get(route('speakers.free_on_date', ['date' => $date]));
        $response->assertOk();
        $response->assertSee($free->name);
        $response->assertDontSee($busy->name);
    }

    public function test_banglish_search_finds_bengali_name(): void
    {
        $speaker = Speaker::create([
            'name' => 'মুফতি আবদুল করিম', 'name_en' => 'Mufti Abdul Karim',
            'slug' => 'mufti-abdul-karim', 'verified' => true, 'status' => 'published',
        ]);

        $response = $this->get(route('speakers.index', ['q' => 'mufti abdul']));
        $response->assertOk();
        $response->assertSee($speaker->name);
    }
}

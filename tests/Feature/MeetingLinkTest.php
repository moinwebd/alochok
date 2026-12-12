<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Services\CalendarService;

class MeetingLinkTest extends AlochokTestCase
{
    public function test_meeting_link_set_only_on_confirmed_booking(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $calendar = app(CalendarService::class);
        $requested = $calendar->requestBooking($speaker, $organiser, [
            'date' => now()->addDays(40)->toDateString(),
        ]);

        // Requested (not confirmed): setting a link fails.
        $this->actingAs($speaker->user)
            ->post(route('speaker.bookings.meeting_link', $requested), [
                'meeting_link' => 'https://meet.google.com/abc-defg-hij',
            ])->assertRedirect()->assertSessionHasErrors('meeting_link');
        $this->assertNull($requested->fresh()->meeting_link);

        // After confirmation it works.
        $confirmed = $calendar->confirmBooking($requested, $this->admin());
        $this->actingAs($speaker->user)
            ->post(route('speaker.bookings.meeting_link', $confirmed), [
                'meeting_link' => 'https://meet.google.com/abc-defg-hij',
            ])->assertRedirect();
        $this->assertSame(
            'https://meet.google.com/abc-defg-hij',
            $confirmed->fresh()->meeting_link
        );
    }

    public function test_meeting_link_visible_only_to_the_two_parties(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $booking = $this->confirmedBooking($speaker, $organiser);
        $booking->update(['meeting_link' => 'https://meet.google.com/abc-defg-hij']);

        // Organiser sees it.
        $this->actingAs($organiser)->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('https://meet.google.com/abc-defg-hij', false);

        // Speaker (owner) sees it.
        $this->actingAs($speaker->user)->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('https://meet.google.com/abc-defg-hij', false);

        // A stranger cannot even open the booking page.
        $this->actingAs($this->organiser())->get(route('bookings.show', $booking))
            ->assertForbidden();
    }

    public function test_stranger_cannot_set_meeting_link(): void
    {
        $speaker = $this->publishedSpeaker();
        $booking = $this->confirmedBooking($speaker);

        $this->actingAs($this->organiser())->post(route('speaker.bookings.meeting_link', $booking), [
            'meeting_link' => 'https://meet.google.com/xyz',
        ])->assertForbidden();
        $this->assertNull($booking->fresh()->meeting_link);
    }

    public function test_unconfirmed_booking_never_shows_a_link(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $booking = Booking::create([
            'speaker_id' => $speaker->id,
            'organiser_id' => $organiser->id,
            'date' => now()->addDays(50)->toDateString(),
            'status' => 'requested',
            'meeting_link' => 'https://meet.google.com/abc-defg-hij',
        ]);

        $this->actingAs($organiser)->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertDontSee('meet.google.com', false);
    }
}

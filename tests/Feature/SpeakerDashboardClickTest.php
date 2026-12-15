<?php

namespace Tests\Feature;

use App\Models\ScheduleSlot;
use App\Services\CalendarService;

/**
 * Speaker dashboard clicks (Moin, 12 Dec 2026: "calender and booking
 * er modde click korle kono kajoi hochse na"). Calendar days and
 * booking rows must respond: free/blocked/imported days fill the
 * block form (JS), booked/pending days link to the booking detail,
 * past days stay inert, booking rows open the detail without
 * breaking their inner confirm/reject forms.
 */
class SpeakerDashboardClickTest extends AlochokTestCase
{
    public function test_calendar_page_days_and_booking_rows_are_clickable(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 12)->startOfDay());

        $speaker = $this->publishedSpeaker();
        $calendar = app(CalendarService::class);

        // Blocked day and imported booked day (no booking behind it).
        ScheduleSlot::create(['speaker_id' => $speaker->id, 'date' => '2026-12-15', 'status' => 'blocked']);
        ScheduleSlot::create(['speaker_id' => $speaker->id, 'date' => '2026-12-16', 'status' => 'booked', 'district' => 'ঢাকা', 'note' => 'imported']);
        // Pending hold with no booking behind it.
        ScheduleSlot::create(['speaker_id' => $speaker->id, 'date' => '2026-12-17', 'status' => 'pending']);
        // Booked with a real booking, and a pending request.
        $confirmed = $calendar->confirmBooking(
            $calendar->requestBooking($speaker, $this->organiser(), ['date' => '2026-12-20', 'district' => 'ঢাকা']),
            $this->admin()
        );
        $requested = $calendar->requestBooking($speaker, $this->organiser(), ['date' => '2026-12-22', 'district' => 'খুলনা']);

        $response = $this->actingAs($speaker->user)->get(route('speaker.calendar'));
        $response->assertOk();

        // Free future day -> block-form button.
        $response->assertSee('data-date="2026-12-14" data-action="block"', false);
        $response->assertSee('ফাঁকা — ক্লিক করলে এই তারিখ বন্ধ করার ফর্মে বসবে', false);
        // Blocked day -> unblock-form button.
        $response->assertSee('data-date="2026-12-15" data-action="unblock"', false);
        $response->assertSee('বন্ধ — ক্লিক করলে আবার ফাঁকা করার ফর্মে বসবে', false);
        // Imported booked day -> unblock-form button.
        $response->assertSee('data-date="2026-12-16" data-action="unblock"', false);
        $response->assertSee('তুলে আনা বুকড তারিখ', false);
        // Pending without booking -> requests section link.
        $response->assertSee('href="#requests" data-calendar-day data-date="2026-12-17" data-action="requests"', false);
        // Booked / pending with booking -> detail links.
        $response->assertSee('href="'.route('bookings.show', $confirmed).'" data-calendar-day data-date="2026-12-20" data-action="detail"', false);
        $response->assertSee('href="'.route('bookings.show', $requested).'" data-calendar-day data-date="2026-12-22" data-action="detail"', false);
        // Past day stays inert: no click target at all.
        $response->assertDontSee('data-date="2026-12-10"', false);

        // Hint text, form hook and the AJAX calendar hooks (the
        // click handling itself lives in app.js by delegation so
        // it survives month swaps — CalendarAjaxTest covers it).
        $response->assertSee('দিনে ক্লিক করলে নিচের ফর্মে তারিখ বসবে; বুকড দিনে ক্লিক করলে বুকিংয়ের বিস্তারিত খুলবে।', false);
        $response->assertSee('id="block-form"', false);
        $response->assertSee('data-calendar-wrap', false);
        $response->assertSee('data-block-form', false);

        // Booking rows: whole row opens detail (stretched link),
        // inner confirm/reject forms still rendered above it.
        $response->assertSee('aria-label="22 Dec 2026 তারিখের বুকিং অনুরোধের বিস্তারিত দেখুন"', false);
        $response->assertSee('action="'.route('speaker.bookings.confirm', $requested).'"', false);
        $response->assertSee('action="'.route('bookings.cancel', $requested).'"', false);
        $response->assertSee('aria-label="20 Dec 2026 তারিখের বুকিংয়ের বিস্তারিত দেখুন"', false);
    }

    public function test_public_profile_calendar_is_unchanged(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 12)->startOfDay());

        $speaker = $this->publishedSpeaker();
        ScheduleSlot::create(['speaker_id' => $speaker->id, 'date' => '2026-12-15', 'status' => 'blocked']);
        ScheduleSlot::create(['speaker_id' => $speaker->id, 'date' => '2026-12-16', 'status' => 'booked', 'district' => 'ঢাকা', 'note' => 'imported']);

        $response = $this->get(route('speakers.show', $speaker->slug));
        $response->assertOk();
        // Free days still link to the booking form; no dashboard
        // click behaviour leaks onto the public profile.
        $response->assertSee('data-book-date="2026-12-14"', false);
        $response->assertDontSee('data-calendar-day', false);
        $response->assertDontSee('দিনে ক্লিক করলে নিচের ফর্মে তারিখ বসবে', false);
    }
}

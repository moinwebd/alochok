<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Reminder;
use App\Models\ScheduleSlot;
use App\Models\WaitlistEntry;
use App\Services\CalendarService;
use Carbon\Carbon;

class BookingCalendarTest extends AlochokTestCase
{
    public function test_request_holds_date_then_confirm_books_it_and_schedules_reminders(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $date = now()->addDays(60)->toDateString();

        $response = $this->actingAs($organiser)->post(route('bookings.store', $speaker->slug), [
            'date' => $date, 'event_type' => 'মাহফিল', 'district' => 'ঢাকা',
        ]);
        $response->assertRedirect(route('organiser.dashboard'));

        $booking = Booking::first();
        $this->assertSame('requested', $booking->status);
        $this->assertNotNull($booking->hold_expires_at);
        $slot = ScheduleSlot::where('speaker_id', $speaker->id)->whereDate('date', $date)->first();
        $this->assertSame('pending', $slot->status);

        // Confirm: slot booked, 5 reminders (60 days out, none in past).
        $this->actingAs($this->speakerUser())->post(route('speaker.bookings.confirm', $booking));
        // The speaker user above does not manage this speaker, so use the service directly.
        $this->assertSame('requested', $booking->fresh()->status);

        $calendar = app(CalendarService::class);
        $admin = $this->admin();
        $calendar->confirmBooking($booking->fresh(), $admin);

        $booking = $booking->fresh();
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame('booked', ScheduleSlot::where('speaker_id', $speaker->id)->whereDate('date', $date)->first()->status);
        $this->assertSame(5, Reminder::where('booking_id', $booking->id)->count());
        $this->assertSame(
            ['confirmed', '30d', '7d', '1d', 'morning'],
            Reminder::where('booking_id', $booking->id)->orderBy('remind_at')->pluck('type')->all()
        );
    }

    public function test_second_request_on_held_date_is_rejected(): void
    {
        $speaker = $this->publishedSpeaker();
        $date = now()->addDays(30)->toDateString();

        $this->actingAs($this->organiser())->post(route('bookings.store', $speaker->slug), ['date' => $date]);
        $response = $this->actingAs($this->organiser())->post(route('bookings.store', $speaker->slug), ['date' => $date]);
        $response->assertSessionHasErrors('date');
        $this->assertSame(1, Booking::count());
    }

    public function test_expired_hold_releases_the_date(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $date = now()->addDays(30)->toDateString();

        $this->actingAs($organiser)->post(route('bookings.store', $speaker->slug), ['date' => $date]);
        $booking = Booking::first();
        $booking->update(['hold_expires_at' => now()->subHour()]);

        $this->artisan('bookings:release-holds')->assertOk();

        $this->assertSame('expired', $booking->fresh()->status);
        $this->assertSame('free', ScheduleSlot::where('speaker_id', $speaker->id)->whereDate('date', $date)->first()->status);

        // The date can be booked again now.
        $this->actingAs($this->organiser())->post(route('bookings.store', $speaker->slug), ['date' => $date]);
        $this->assertSame(2, Booking::count());
    }

    public function test_date_outside_24_months_is_rejected(): void
    {
        $speaker = $this->publishedSpeaker();
        $date = now()->addMonths(25)->toDateString();

        $response = $this->actingAs($this->organiser())->post(route('bookings.store', $speaker->slug), ['date' => $date]);
        $response->assertSessionHasErrors('date');
        $this->assertSame(0, Booking::count());
    }

    public function test_cancel_frees_date_and_offers_it_to_waitlist(): void
    {
        $speaker = $this->publishedSpeaker();
        $calendar = app(CalendarService::class);
        $admin = $this->admin();
        $organiser = $this->organiser();
        $waiter = $this->organiser();
        $date = now()->addDays(40);

        $booking = $calendar->requestBooking($speaker, $organiser, ['date' => $date->toDateString(), 'district' => 'ঢাকা']);
        $calendar->confirmBooking($booking, $admin);

        WaitlistEntry::create([
            'speaker_id' => $speaker->id, 'organiser_id' => $waiter->id,
            'date' => $date->toDateString(), 'status' => 'waiting', 'position' => 1,
        ]);

        $calendar->cancelBooking($booking->fresh(), $admin, 'আয়োজক বাতিল করেছেন।');

        // The freed date is held (pending) for the waitlisted
        // organiser during the 24h offer window.
        $slot = ScheduleSlot::where('speaker_id', $speaker->id)->whereDate('date', $date->toDateString())->first();
        $this->assertSame('pending', $slot->status);
        $entry = WaitlistEntry::first();
        $this->assertSame('waitlist_offer:'.$entry->id, $slot->note);
        $this->assertSame('offered', $entry->status);
        $this->assertNotNull($entry->offered_expires_at);

        // Accepting the offer creates a new booking request.
        $response = $this->actingAs($waiter)->post(route('waitlist.accept', $entry));
        $response->assertRedirect(route('organiser.dashboard'));
        $this->assertSame('converted', $entry->fresh()->status);
    }

    public function test_blocked_day_cannot_be_booked(): void
    {
        $speaker = $this->publishedSpeaker();
        $calendar = app(CalendarService::class);
        $admin = $this->admin();
        $date = now()->addDays(20);
        $calendar->setBlocked($speaker, $date, true, $admin);

        $response = $this->actingAs($this->organiser())->post(route('bookings.store', $speaker->slug), ['date' => $date->toDateString()]);
        $response->assertSessionHasErrors('date');
    }

    public function test_admin_can_import_booked_dates(): void
    {
        $speaker = $this->publishedSpeaker();
        $calendar = app(CalendarService::class);
        $count = $calendar->importBookedDates($speaker, [
            now()->addDays(10)->toDateString(),
            now()->addDays(11)->toDateString(),
        ], 'ঢাকা', $this->admin());

        $this->assertSame(2, $count);
        $this->assertSame(2, ScheduleSlot::where('speaker_id', $speaker->id)->where('status', 'booked')->count());
    }
}

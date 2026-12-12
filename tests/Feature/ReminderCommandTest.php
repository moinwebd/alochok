<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Reminder;
use App\Services\CalendarService;

class ReminderCommandTest extends AlochokTestCase
{
    public function test_send_reminders_sends_due_ones_and_marks_them_sent(): void
    {
        $speaker = $this->publishedSpeaker();
        $calendar = app(CalendarService::class);
        $booking = $calendar->requestBooking($speaker, $this->organiser(), [
            'date' => now()->addDays(60)->toDateString(), 'district' => 'ঢাকা',
        ]);
        $calendar->confirmBooking($booking, $this->admin());

        // The confirmation reminder is sent at confirmation time
        // (it is the confirmation notice, not a duplicate of it).
        $reminder = Reminder::where('booking_id', $booking->id)->where('type', 'confirmed')->first();
        $this->assertNotNull($reminder);
        $this->assertNotNull($reminder->sent_at);

        // Make the 7-day reminder due; the command sends it.
        $week = Reminder::where('booking_id', $booking->id)->where('type', '7d')->first();
        $week->update(['remind_at' => now()->subHour()]);
        $this->artisan('reminders:send')->assertOk();
        $this->assertNotNull($week->fresh()->sent_at);
        // The remaining 3 are still in the future and unsent.
        $this->assertSame(3, Reminder::where('booking_id', $booking->id)->whereNull('sent_at')->count());
    }

    public function test_reminders_for_non_confirmed_bookings_are_dropped(): void
    {
        $speaker = $this->publishedSpeaker();
        $booking = Booking::create([
            'speaker_id' => $speaker->id, 'organiser_id' => $this->organiser()->id,
            'date' => now()->addDays(30)->toDateString(), 'status' => 'cancelled',
        ]);
        Reminder::create(['booking_id' => $booking->id, 'type' => '7d', 'remind_at' => now()->subHour()]);

        $this->artisan('reminders:send')->assertOk();
        $this->assertSame(0, Reminder::count());
    }
}

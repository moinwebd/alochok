<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Reminder;
use App\Models\User;
use App\Notifications\ReminderDueNotification;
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

    private function reminderNotifications(User $user, string $kind): int
    {
        return $user->notifications()->get()
            ->filter(fn ($n) => ($n->data['type'] ?? '') === 'reminder' && ($n->data['kind'] ?? '') === $kind)
            ->count();
    }

    public function test_short_notice_booking_skips_past_thresholds(): void
    {
        $speaker = $this->publishedSpeaker();
        $calendar = app(CalendarService::class);
        // Confirmed only 5 days ahead: the 30d and 7d moments are
        // already past, so only confirmed + 1d + morning exist.
        $booking = $calendar->requestBooking($speaker, $this->organiser(), [
            'date' => now()->addDays(5)->toDateString(), 'district' => 'ঢাকা',
        ]);
        $calendar->confirmBooking($booking, $this->admin());

        $types = Reminder::where('booking_id', $booking->id)->pluck('type')->sort()->values()->all();
        $this->assertSame(['1d', 'confirmed', 'morning'], $types);
    }

    public function test_due_reminder_reaches_organiser_speaker_and_assistant_once(): void
    {
        $assistant = $this->speakerUser();
        $speaker = $this->publishedSpeaker(['assistant_user_id' => $assistant->id]);
        $organiser = $this->organiser();
        $calendar = app(CalendarService::class);
        $booking = $calendar->requestBooking($speaker, $organiser, [
            'date' => now()->addDays(60)->toDateString(), 'district' => 'ঢাকা',
        ]);
        $calendar->confirmBooking($booking, $this->admin());

        Reminder::where('booking_id', $booking->id)->where('type', '7d')
            ->update(['remind_at' => now()->subHour()]);
        $this->artisan('reminders:send')->assertOk();
        // Re-running (next 15-minute tick) must not duplicate.
        $this->artisan('reminders:send')->assertOk();

        foreach ([$organiser, $speaker->user, $assistant] as $user) {
            $this->assertSame(1, $this->reminderNotifications($user, 'confirmed'));
            $this->assertSame(1, $this->reminderNotifications($user, '7d'));
        }
    }

    public function test_assistant_who_is_the_owner_gets_one_copy(): void
    {
        $speaker = $this->publishedSpeaker();
        $speaker->update(['assistant_user_id' => $speaker->user_id]);
        $calendar = app(CalendarService::class);
        $booking = $calendar->requestBooking($speaker, $this->organiser(), [
            'date' => now()->addDays(60)->toDateString(), 'district' => 'ঢাকা',
        ]);
        $calendar->confirmBooking($booking, $this->admin());

        Reminder::where('booking_id', $booking->id)->where('type', '7d')
            ->update(['remind_at' => now()->subHour()]);
        $this->artisan('reminders:send')->assertOk();

        $this->assertSame(1, $this->reminderNotifications($speaker->user, 'confirmed'));
        $this->assertSame(1, $this->reminderNotifications($speaker->user, '7d'));
    }

    public function test_downtime_burst_sends_only_the_latest_due_reminder(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $calendar = app(CalendarService::class);
        $booking = $calendar->requestBooking($speaker, $organiser, [
            'date' => now()->addDays(60)->toDateString(), 'district' => 'ঢাকা',
        ]);
        $calendar->confirmBooking($booking, $this->admin());

        // Scheduler was down for weeks: 30d, 7d and 1d are all due
        // at once. Only the latest (1d) should be sent — three
        // copies with wrong labels ("৩০ দিন বাকি") help nobody.
        Reminder::where('booking_id', $booking->id)
            ->whereIn('type', ['30d', '7d', '1d'])
            ->update(['remind_at' => now()->subHour()]);
        $this->artisan('reminders:send')->assertOk();

        $this->assertSame(0, $this->reminderNotifications($organiser, '30d'));
        $this->assertSame(0, $this->reminderNotifications($organiser, '7d'));
        $this->assertSame(1, $this->reminderNotifications($organiser, '1d'));
        // Superseded ones are closed, not left to fire next tick.
        $this->assertSame(0, Reminder::where('booking_id', $booking->id)
            ->whereIn('type', ['30d', '7d', '1d'])->whereNull('sent_at')->count());
    }

    public function test_reminder_for_a_past_event_is_never_sent(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        // Event was yesterday; booking still 'confirmed' because
        // the complete-past job has not run yet (scheduler down).
        $booking = Booking::create([
            'speaker_id' => $speaker->id, 'organiser_id' => $organiser->id,
            'date' => now()->subDay()->toDateString(), 'status' => 'confirmed',
        ]);
        Reminder::create(['booking_id' => $booking->id, 'type' => 'morning', 'remind_at' => now()->subHour()]);

        $this->artisan('reminders:send')->assertOk();

        $this->assertSame(0, $this->reminderNotifications($organiser, 'morning'));
        $this->assertSame(0, Reminder::count());
    }

    public function test_reminder_mail_links_to_the_booking(): void
    {
        $speaker = $this->publishedSpeaker();
        $booking = Booking::create([
            'speaker_id' => $speaker->id, 'organiser_id' => $this->organiser()->id,
            'date' => now()->addDays(7)->toDateString(), 'status' => 'confirmed',
            'district' => 'ঢাকা',
        ]);

        $mail = (new ReminderDueNotification($booking, '7d'))->toMail($booking->organiser);
        $this->assertSame(route('bookings.show', $booking->id), $mail->actionUrl);
    }
}

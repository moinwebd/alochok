<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ScheduleSlot;
use App\Services\CalendarService;

class MultiEventSlotTest extends AlochokTestCase
{
    public function test_cancelling_slot_owner_repoints_slot_to_other_live_booking(): void
    {
        $speaker = $this->publishedSpeaker(['allow_multiple_per_day' => true]);
        $calendar = app(CalendarService::class);
        $date = now()->addDays(45)->toDateString();

        $first = $calendar->requestBooking($speaker, $this->organiser(), ['date' => $date]);
        $second = $calendar->requestBooking($speaker, $this->organiser(), ['date' => $date]);

        $slot = ScheduleSlot::where('speaker_id', $speaker->id)->whereDate('date', $date)->first();
        $this->assertSame('pending', $slot->status);
        // Latest booking owns the slot row.
        $this->assertSame($second->id, $slot->booking_id);

        // Cancel the owner: the slot must re-point to the first booking,
        // not go free while a live booking still exists.
        $calendar->cancelBooking($second->fresh(), $this->admin(), 'পরিবর্তন');
        $slot = $slot->fresh();
        $this->assertSame('pending', $slot->status);
        $this->assertSame($first->id, $slot->booking_id);

        // Cancel the last live booking: now the day is free.
        $calendar->cancelBooking($first->fresh(), $this->admin(), 'পরিবর্তন');
        $this->assertSame('free', $slot->fresh()->status);
        $this->assertNull($slot->fresh()->booking_id);
    }

    public function test_expired_hold_repoints_slot_to_other_live_booking(): void
    {
        $speaker = $this->publishedSpeaker(['allow_multiple_per_day' => true]);
        $calendar = app(CalendarService::class);
        $date = now()->addDays(46)->toDateString();

        $first = $calendar->requestBooking($speaker, $this->organiser(), ['date' => $date]);
        $second = $calendar->requestBooking($speaker, $this->organiser(), ['date' => $date]);
        $second->update(['hold_expires_at' => now()->subHour()]);

        $released = $calendar->releaseExpiredHolds();
        $this->assertSame(1, $released);
        $this->assertSame('expired', $second->fresh()->status);

        $slot = ScheduleSlot::where('speaker_id', $speaker->id)->whereDate('date', $date)->first();
        $this->assertSame('pending', $slot->status);
        $this->assertSame($first->id, $slot->booking_id);
        $this->assertSame('requested', $first->fresh()->status);
    }

    public function test_single_booking_cancel_still_frees_the_day(): void
    {
        $speaker = $this->publishedSpeaker();
        $calendar = app(CalendarService::class);
        $date = now()->addDays(47)->toDateString();

        $booking = $calendar->requestBooking($speaker, $this->organiser(), ['date' => $date]);
        $calendar->cancelBooking($booking, $this->admin(), 'বাতিল');

        $slot = ScheduleSlot::where('speaker_id', $speaker->id)->whereDate('date', $date)->first();
        $this->assertSame('free', $slot->status);
        $this->assertSame(1, Booking::where('status', 'cancelled')->count());
    }
}

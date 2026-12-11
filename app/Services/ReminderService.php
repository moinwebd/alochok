<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Reminder;
use App\Notifications\ReminderDueNotification;
use Carbon\Carbon;

/**
 * Reminders for a confirmed booking — confirmation at once, then
 * 30 days, 7 days, 1 day before, and the morning of the event.
 * In-app notification + email (log driver in local dev). No SMS yet.
 */
class ReminderService
{
    public function scheduleFor(Booking $booking): void
    {
        $date = $booking->date->copy()->startOfDay();

        $plan = [
            ['confirmed', now()],
            ['30d', $date->copy()->subDays(30)->setTime(9, 0)],
            ['7d', $date->copy()->subDays(7)->setTime(9, 0)],
            ['1d', $date->copy()->subDay()->setTime(18, 0)],
            ['morning', $date->copy()->setTime(8, 0)],
        ];

        foreach ($plan as [$type, $at]) {
            // Skip reminders that are already in the past (except the
            // confirmation notice, which is always sent now).
            if ($type !== 'confirmed' && $at->isPast()) {
                continue;
            }
            Reminder::firstOrCreate(
                ['booking_id' => $booking->id, 'type' => $type],
                ['remind_at' => $at],
            );
        }
    }

    /** Send every due, unsent reminder. Returns how many were sent. */
    public function sendDue(): int
    {
        $sent = 0;
        $due = Reminder::due()->with('booking.speaker', 'booking.organiser')->get();

        foreach ($due as $reminder) {
            $booking = $reminder->booking;
            if (! $booking || $booking->status !== 'confirmed') {
                $reminder->delete();
                continue;
            }

            $notification = new ReminderDueNotification($booking, $reminder->type);
            $booking->organiser->notify($notification);
            if ($booking->speaker->user) {
                $booking->speaker->user->notify($notification);
            }
            if ($booking->speaker->assistant) {
                $booking->speaker->assistant->notify($notification);
            }

            $reminder->update(['sent_at' => now()]);
            $sent++;
        }

        return $sent;
    }
}

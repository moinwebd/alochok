<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Reminder;
use App\Models\PremiumRequest;
use App\Notifications\DecisionNotification;
use App\Notifications\ReminderDueNotification;

/**
 * Reminders for a confirmed booking — confirmation at once, then
 * 30 days, 7 days, 1 day before, and the morning of the event.
 * In-app notification + email (log driver in local dev). No SMS yet.
 */
class ReminderService
{
    /** Threshold order, earliest first — used to supersede stale ones. */
    private const ORDER = ['confirmed' => 0, '30d' => 1, '7d' => 2, '1d' => 3, 'morning' => 4];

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

    /** Send the at-confirmation reminder right away. */
    public function sendConfirmed(Booking $booking): void
    {
        $reminder = Reminder::where('booking_id', $booking->id)
            ->where('type', 'confirmed')->whereNull('sent_at')->first();
        if (! $reminder || ! $this->claim($reminder)) {
            return;
        }
        $this->notify($booking, 'confirmed');
    }

    /** Send every due, unsent reminder. Returns how many were sent. */
    public function sendDue(): int
    {
        $sent = 0;
        $due = Reminder::due()
            ->with('booking.speaker.user', 'booking.speaker.assistant', 'booking.organiser')
            ->get()
            ->groupBy('booking_id');

        foreach ($due as $reminders) {
            $booking = $reminders->first()->booking;

            // Cancelled/completed/expired bookings never remind.
            // Neither does an event whose date has already passed
            // (scheduler was down past the event) — "আজ অনুষ্ঠান"
            // the day after helps nobody.
            if (! $booking || $booking->status !== 'confirmed'
                || $booking->speaker?->trashed()
                || $booking->date->copy()->startOfDay()->lessThan(today())) {
                foreach ($reminders as $reminder) {
                    $reminder->delete();
                }
                continue;
            }

            // Downtime catch-up: if several thresholds came due
            // while the scheduler was off, send only the latest
            // one. The earlier ones are superseded — sending all
            // of them would mean three copies, two with wrong
            // labels ("৩০ দিন বাকি" the day before the event).
            $latest = $reminders->sortBy(fn (Reminder $r) => self::ORDER[$r->type] ?? 0)->last();
            foreach ($reminders as $reminder) {
                if ($reminder->isNot($latest)) {
                    $this->claim($reminder); // close as superseded
                }
            }

            // Atomic claim: even if two scheduler runs overlap,
            // only the run that flips sent_at sends the reminder.
            if (! $this->claim($latest)) {
                continue;
            }
            $this->notify($booking, $latest->type);
            $sent++;
        }

        return $sent;
    }

    /**
     * Premium expiry reminders (audit gap): 7 days and 1 day before
     * expiry, in-app + email via DecisionNotification, deduped by
     * the sent-at stamps claimed atomically. Deleted speakers are
     * skipped (premium is paused, M4).
     */
    public function sendPremiumExpiryReminders(): int
    {
        $sent = 0;
        $candidates = PremiumRequest::where('status', 'approved')
            ->whereNotNull('expires_at')
            ->where('expires_at', '>', now())
            ->where('expires_at', '<=', now()->addDays(7))
            ->with('speaker.user')
            ->get();
        foreach ($candidates as $premium) {
            $speaker = $premium->speaker;
            if (! $speaker || $speaker->trashed() || ! $speaker->user) {
                continue;
            }
            $withinOneDay = $premium->expires_at->lessThanOrEqualTo(now()->addDay());
            if ($withinOneDay) {
                if ($premium->expiry_reminder_1d_sent_at) {
                    continue;
                }
                $claimed = PremiumRequest::whereKey($premium->id)
                    ->whereNull('expiry_reminder_1d_sent_at')
                    ->update([
                        'expiry_reminder_1d_sent_at' => now(),
                        'expiry_reminder_7d_sent_at' => $premium->expiry_reminder_7d_sent_at ?? now(),
                    ]);
                $when = 'আগামীকাল';
            } else {
                if ($premium->expiry_reminder_7d_sent_at) {
                    continue;
                }
                $claimed = PremiumRequest::whereKey($premium->id)
                    ->whereNull('expiry_reminder_7d_sent_at')
                    ->update(['expiry_reminder_7d_sent_at' => now()]);
                $when = '৭ দিনের মধ্যে';
            }
            if ($claimed !== 1) {
                continue;
            }
            \App\Support\SafeNotify::send($speaker->user, new DecisionNotification(
                'premium_expiry_reminder',
                'প্রিমিয়ামের মেয়াদ শেষ হতে চলেছে',
                'আপনার প্রিমিয়াম প্রোফাইলের মেয়াদ '.$when.' শেষ হবে ('
                    .$premium->expires_at->format('d M Y').')। নবায়ন করলে মেয়াদ বর্তমান মেয়াদের পর থেকে বাড়বে।',
                route('speaker.premium.index'),
            ));
            $sent++;
        }

        return $sent;
    }

    /** Flip sent_at exactly once; false when another run won. */
    private function claim(Reminder $reminder): bool
    {
        return Reminder::whereKey($reminder->id)
            ->whereNull('sent_at')
            ->update(['sent_at' => now()]) === 1;
    }

    /** Organiser + speaker owner + assistant, each at most once. */
    private function notify(Booking $booking, string $type): void
    {
        $notification = new ReminderDueNotification($booking, $type);
        $recipients = collect([
            $booking->organiser,
            $booking->speaker?->user,
            $booking->speaker?->assistant,
        ])->filter()->unique('id');

        foreach ($recipients as $recipient) {
            \App\Support\SafeNotify::send($recipient, $notification);
        }
    }
}

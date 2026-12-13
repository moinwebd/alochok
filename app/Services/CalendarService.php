<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Reminder;
use App\Models\ScheduleSlot;
use App\Models\Speaker;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Notifications\BookingCancelledNotification;
use App\Notifications\BookingConfirmedNotification;
use App\Notifications\BookingRequestedNotification;
use App\Notifications\DecisionNotification;
use App\Notifications\WaitlistOfferedNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The 24-month calendar: booking requests, 72-hour holds,
 * double-booking prevention, confirmation, cancellation and
 * the waitlist. All date mutations go through here so the slot
 * and the booking can never disagree.
 */
class CalendarService
{
    public const HOLD_HOURS = 72;
    public const OFFER_HOURS = 24;
    public const MAX_MONTHS_AHEAD = 24;

    /** Is this date bookable at all (future, within 24 months)? */
    public function dateIsBookable(Carbon $date): bool
    {
        $today = today();
        $max = $today->copy()->addMonths(self::MAX_MONTHS_AHEAD)->endOfMonth();
        return $date->greaterThanOrEqualTo($today) && $date->lessThanOrEqualTo($max);
    }

    /**
     * Request a booking. Holds the date (slot -> pending) for 72h.
     * Throws ValidationException when the date is taken or unbookable.
     */
    public function requestBooking(Speaker $speaker, User $organiser, array $data, bool $byAdmin = false, ?WaitlistEntry $waitlistOffer = null): Booking
    {
        $date = Carbon::parse($data['date'])->startOfDay();

        if (! $this->dateIsBookable($date)) {
            throw ValidationException::withMessages([
                'date' => 'এই তারিখে বুকিং করা যাবে না — শুধু আজ থেকে আগামী ২৪ মাসের মধ্যে।',
            ]);
        }

        return DB::transaction(function () use ($speaker, $organiser, $data, $date, $byAdmin, $waitlistOffer) {
            // Lock the slot row so two simultaneous requests cannot
            // both hold the same day.
            $slot = ScheduleSlot::where('speaker_id', $speaker->id)
                ->whereDate('date', $date->toDateString())
                ->lockForUpdate()
                ->first();

            // M5 capacity: live bookings (holds + confirmed) count
            // against the speaker's daily cap. Blocked and imported
            // booked days are unavailable at any cap.
            $isOwnOfferHold = $slot
                && $slot->status === 'pending'
                && ! $slot->booking_id
                && $waitlistOffer
                && $slot->note === 'waitlist_offer:'.$waitlistOffer->id;
            $offerHoldForOther = $slot
                && $slot->status === 'pending'
                && ! $slot->booking_id
                && is_string($slot->note)
                && str_starts_with($slot->note, 'waitlist_offer:')
                && ! $isOwnOfferHold;
            $liveCount = Booking::where('speaker_id', $speaker->id)
                ->whereDate('date', $date->toDateString())
                ->whereIn('status', ['requested', 'confirmed'])
                ->lockForUpdate()->count();
            $unavailable = ($slot && $slot->status === 'blocked')
                || ($slot && $slot->status === 'booked' && ! $slot->booking_id)
                || $liveCount + ($offerHoldForOther ? 1 : 0) >= $speaker->effectiveDailyCap();
            if ($unavailable) {
                throw ValidationException::withMessages([
                    'date' => 'এই তারিখটি ইতিমধ্যে বুকড / অনুরোধ ঝুলে আছে। অপেক্ষমাণ তালিকায় নাম রাখতে পারেন।',
                ]);
            }

            $booking = Booking::create([
                'speaker_id' => $speaker->id,
                'organiser_id' => $organiser->id,
                'date' => $date->toDateString(),
                'status' => 'requested',
                'event_type' => $data['event_type'] ?? null,
                'district' => $data['district'] ?? null,
                'venue' => $data['venue'] ?? null,
                'details' => $data['details'] ?? null,
                'contact_phone' => $data['contact_phone'] ?? $organiser->phone,
                'contact_email' => $data['contact_email'] ?? $organiser->email,
                'hold_expires_at' => now()->addHours(self::HOLD_HOURS),
                'created_by_admin' => $byAdmin,
            ]);

            $this->setSlot($speaker->id, $date->toDateString(), [
                'status' => 'pending', 'booking_id' => $booking->id, 'district' => $data['district'] ?? null, 'note' => null,
            ]);

            // Every booking opens its chat thread immediately, so the
            // organiser and speaker can talk from the booking page.
            app(ChatService::class)->threadFor($speaker, $organiser, $booking);

            ActivityLog::record($organiser, 'booking.requested', $booking, [
                'speaker' => $speaker->name, 'date' => $date->toDateString(),
            ]);

            // Notify the speaker (and their assistant, if any).
            $this->notifySpeaker($speaker, new BookingRequestedNotification($booking));

            return $booking;
        });
    }

    /** Confirm a requested booking: slot -> booked, reminders scheduled. */
    public function confirmBooking(Booking $booking, User $actor): Booking
    {
        // Compare by calendar day: the date cast is midnight, so
        // isPast() would reject a booking for TODAY. Today is
        // confirmable; only a day before today is not.
        if ($booking->date->copy()->startOfDay()->lessThan(today())) {
            throw ValidationException::withMessages([
                'booking' => 'অনুষ্ঠানের তারিখ পেরিয়ে গেছে — এই বুকিং আর নিশ্চিত করা যাবে না।',
            ]);
        }
        if ($booking->hold_expires_at && $booking->hold_expires_at->isPast()) {
            throw ValidationException::withMessages([
                'booking' => '৭২ ঘণ্টার ধরে-রাখার সময় শেষ — আয়োজককে নতুন অনুরোধ পাঠাতে বলুন।',
            ]);
        }
        if ($booking->status !== 'requested') {
            throw ValidationException::withMessages([
                'booking' => 'শুধু অনুরোধের অবস্থায় থাকা বুকিং নিশ্চিত করা যায়।',
            ]);
        }

        return DB::transaction(function () use ($booking, $actor) {
            // Re-read under lock: the checks above used the caller's
            // copy, which may be stale by the time we confirm.
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($booking->status !== 'requested') {
                throw ValidationException::withMessages([
                    'booking' => 'শুধু অনুরোধের অবস্থায় থাকা বুকিং নিশ্চিত করা যায়।',
                ]);
            }

            // Double-booking guard. The request-time check is not
            // enough: between request and confirmation the day may
            // have been blocked, imported as booked, or confirmed
            // for another organiser (multi-request days, admin
            // actions, direct slot edits). Lock the slot row so a
            // simultaneous confirm cannot slip past either.
            $speaker = $booking->speaker;
            $slot = ScheduleSlot::where('speaker_id', $booking->speaker_id)
                ->whereDate('date', $booking->date->toDateString())
                ->lockForUpdate()
                ->first();

            // An imported booked day (no booking behind it) blocks
            // everyone at any cap.
            $slotTakenByOther = $slot
                && $slot->status === 'booked'
                && ! $slot->booking_id;

            // M5: confirmed bookings may not exceed the daily cap.
            $otherConfirmedCount = Booking::where('speaker_id', $booking->speaker_id)
                ->whereDate('date', $booking->date->toDateString())
                ->where('status', 'confirmed')
                ->whereKeyNot($booking->id)
                ->lockForUpdate()
                ->count();
            $otherConfirmed = $otherConfirmedCount >= $speaker->effectiveDailyCap();

            if (($slot && $slot->status === 'blocked') || $slotTakenByOther || $otherConfirmed) {
                throw ValidationException::withMessages([
                    'booking' => 'এই তারিখটি আর ফাঁকা নেই — অন্য বুকিং নিশ্চিত হয়েছে বা তারিখটি বন্ধ/বুকড করা হয়েছে। এই বুকিং নিশ্চিত করা যাবে না।',
                ]);
            }

            $booking->update([
                'status' => 'confirmed',
                'confirmed_at' => now(),
                'hold_expires_at' => null,
            ]);

            $this->setSlot($booking->speaker_id, $booking->date->toDateString(), [
                'status' => 'booked', 'booking_id' => $booking->id, 'district' => $booking->district, 'note' => null,
            ]);

            app(ReminderService::class)->scheduleFor($booking);

            ActivityLog::record($actor, 'booking.confirmed', $booking);
            // The 'confirmed' reminder IS the confirmation notice —
            // sending BookingConfirmedNotification too would duplicate it.
            app(ReminderService::class)->sendConfirmed($booking->fresh());

            return $booking->fresh();
        });
    }

    /** Cancel: frees the day, then offers it to the waitlist. */
    public function cancelBooking(Booking $booking, User $actor, ?string $reason = null): Booking
    {
        if (in_array($booking->status, ['cancelled', 'expired', 'completed'], true)) {
            throw ValidationException::withMessages([
                'booking' => 'এই বুকিংটি ইতিমধ্যে শেষ অবস্থায় আছে।',
            ]);
        }

        return DB::transaction(function () use ($booking, $actor, $reason) {
            // H3: re-read under lock; a concurrent cancel/confirm
            // that already finished wins, this one is told plainly
            // instead of double-notifying.
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if (in_array($booking->status, ['cancelled', 'expired', 'completed'], true)) {
                throw ValidationException::withMessages([
                    'booking' => 'এই বুকিংটি ইতিমধ্যে নিষ্পত্তি হয়ে গেছে — আবার বাতিল করা যাবে না।',
                ]);
            }
            ScheduleSlot::where('speaker_id', $booking->speaker_id)
                ->whereDate('date', $booking->date->toDateString())
                ->lockForUpdate()->first();
            $booking->update([
                'status' => 'cancelled',
                'cancelled_reason' => $reason,
                'cancelled_by' => $actor->id,
                'hold_expires_at' => null,
            ]);
            $booking->reminders()->whereNull('sent_at')->delete();

            ScheduleSlot::where('speaker_id', $booking->speaker_id)
                ->whereDate('date', $booking->date->toDateString())
                ->where('booking_id', $booking->id)
                ->update(['status' => 'free', 'booking_id' => null, 'district' => null]);

            // Multi-events-per-day: if another live booking exists for
            // this day, the slot now belongs to it instead of going free.
            $this->repointSlotToLiveBooking($booking->speaker_id, $booking->date->toDateString());

            ActivityLog::record($actor, 'booking.cancelled', $booking, ['reason' => $reason]);

            \App\Support\SafeNotify::send($booking->organiser, new BookingCancelledNotification($booking, $reason));
            $this->notifySpeaker($booking->speaker, new BookingCancelledNotification($booking, $reason));

            // Approved advance money on a now-cancelled booking:
            // admins must decide on the refund. (The payment hook
            // in AppServiceProvider only covers the reverse order —
            // approval AFTER cancellation — so cancelling here
            // would otherwise leave the money unnoticed.)
            foreach ($booking->payments()->where('status', 'approved')->get() as $payment) {
                foreach (User::where('is_admin', true)->get() as $admin) {
                    \App\Support\SafeNotify::send($admin, new DecisionNotification(
                        'payment_refund_decision',
                        'বাতিল বুকিংয়ে অনুমোদিত পেমেন্ট — ফেরতের সিদ্ধান্ত দরকার',
                        ($booking->speaker?->name ?? 'বক্তা').' — বাতিল হওয়া বুকিংয়ে ৳'
                            .number_format($payment->amount_bdt)
                            .' অগ্রিম অনুমোদিত আছে (TrxID: '.$payment->trx_id
                            .')। ফেরত দেওয়া হবে কি না সিদ্ধান্ত নিন।',
                        route('bookings.show', $booking->id),
                        ['booking_id' => $booking->id, 'payment_id' => $payment->id],
                    ));
                }
            }

            // Any cancellation that frees capacity — requested hold
            // or confirmed booking — offers the date to the waitlist.
            $this->offerToNextWaitlisted($booking->speaker, $booking->date);

            return $booking->fresh();
        });
    }

    /** Release every requested booking whose 72h hold has expired. */
    public function releaseExpiredHolds(): int
    {
        $released = 0;
        $expired = Booking::where('status', 'requested')
            ->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '<=', now())
            ->get();

        foreach ($expired as $booking) {
            $didRelease = DB::transaction(function () use ($booking, &$released) {
                $booking = Booking::whereKey($booking->id)->lockForUpdate()->first();
                if (! $booking || $booking->status !== 'requested'
                    || ! $booking->hold_expires_at || $booking->hold_expires_at->isFuture()) {
                    return false; // confirmed/cancelled meanwhile (H3)
                }
                $booking->update(['status' => 'expired', 'hold_expires_at' => null]);
                ScheduleSlot::where('speaker_id', $booking->speaker_id)
                    ->whereDate('date', $booking->date->toDateString())
                    ->where('booking_id', $booking->id)
                    ->update(['status' => 'free', 'booking_id' => null, 'district' => null]);
                // Multi-events-per-day: hand the slot to another live
                // booking for the same day, if one exists.
                $this->repointSlotToLiveBooking($booking->speaker_id, $booking->date->toDateString());
                ActivityLog::record(null, 'booking.hold_expired', $booking);
                \App\Support\SafeNotify::send($booking->organiser, new DecisionNotification(
                    'booking_hold_expired', 'বুকিং অনুরোধের সময় শেষ',
                    $booking->speaker->name.'-এর '.$booking->date->format('d M Y').' তারিখের অনুরোধে ৭২ ঘণ্টায় সাড়া মেলেনি, তাই তারিখটি ছেড়ে দেওয়া হয়েছে। চাইলে নতুন অনুরোধ পাঠান।',
                    route('bookings.show', $booking->id),
                    ['booking_id' => $booking->id],
                ));
                $this->notifySpeaker($booking->speaker, new DecisionNotification(
                    'booking_hold_expired', 'বুকিং অনুরোধের সময় শেষ',
                    $booking->date->format('d M Y').' তারিখের অনুরোধে ৭২ ঘণ্টায় সাড়া দেওয়া হয়নি, তাই তারিখটি ছেড়ে দেওয়া হয়েছে।',
                    route('speaker.dashboard'),
                    ['booking_id' => $booking->id],
                ));
                $released++;
                return true;
            });
            if ($didRelease) {
                $this->offerToNextWaitlisted($booking->speaker, $booking->date);
            }
        }

        return $released;
    }

    /** Offer a freed date to the first waiting organiser (24h to accept). */
    public function offerToNextWaitlisted(Speaker $speaker, Carbon $date): ?WaitlistEntry
    {
        if (! $this->dateIsBookable($date->copy()->startOfDay())) {
            return null;
        }

        return DB::transaction(function () use ($speaker, $date) {
            $entry = WaitlistEntry::where('speaker_id', $speaker->id)
                ->whereDate('date', $date->toDateString())
                ->waiting()
                ->lockForUpdate()
                ->first();

            if (! $entry) {
                return null;
            }

            $slot = ScheduleSlot::where('speaker_id', $speaker->id)
                ->whereDate('date', $date->toDateString())
                ->lockForUpdate()
                ->first();

            // Never offer a date that is actually taken: booked,
            // blocked, held by a live booking (single-event speaker),
            // or already held for another waitlist offer.
            if ($slot && $slot->status === 'blocked') {
                return null;
            }
            // M5: offer only when capacity actually remains.
            $liveCount = Booking::where('speaker_id', $speaker->id)
                ->whereDate('date', $date->toDateString())
                ->whereIn('status', ['requested', 'confirmed'])
                ->lockForUpdate()->count();
            if ($liveCount >= $speaker->effectiveDailyCap()) {
                return null;
            }
            if ($slot && $slot->status === 'booked' && ! $slot->booking_id) {
                return null; // imported booked day
            }
            if ($slot && $slot->status === 'pending' && ! $slot->booking_id
                && is_string($slot->note) && str_starts_with($slot->note, 'waitlist_offer:')) {
                return null;
            }

            $entry->update([
                'status' => 'offered',
                'offered_at' => now(),
                'offered_expires_at' => now()->addHours(self::OFFER_HOURS),
            ]);

            // Hold the date for this organiser during the offer
            // window so nobody else can take it from under them.
            $this->setSlot($speaker->id, $date->toDateString(), [
                'status' => 'pending', 'booking_id' => null,
                'district' => null, 'note' => 'waitlist_offer:'.$entry->id,
            ]);

            \App\Support\SafeNotify::send($entry->organiser, new WaitlistOfferedNotification($entry));

            return $entry;
        });
    }

    /** Expire waitlist offers nobody accepted in time; offer the next. */
    public function releaseExpiredOffers(): int
    {
        $count = 0;
        $offers = WaitlistEntry::where('status', 'offered')
            ->whereNotNull('offered_expires_at')
            ->where('offered_expires_at', '<=', now())
            ->get();

        foreach ($offers as $entry) {
            $didExpire = DB::transaction(function () use ($entry, &$count) {
                $entry = WaitlistEntry::whereKey($entry->id)->lockForUpdate()->first();
                if (! $entry || $entry->status !== 'offered'
                    || ! $entry->offered_expires_at || $entry->offered_expires_at->isFuture()) {
                    return false; // accepted/left meanwhile (H3)
                }
                $entry->update(['status' => 'expired']);
                $count++;

                // Release this offer's hold on the date (unless a live
                // booking has since claimed the slot), then offer on.
                $slot = ScheduleSlot::where('speaker_id', $entry->speaker_id)
                    ->whereDate('date', $entry->date->toDateString())
                    ->where('note', 'waitlist_offer:'.$entry->id)
                    ->first();
                if ($slot && ! $slot->booking_id) {
                    $slot->update(['status' => 'free', 'district' => null, 'note' => null]);
                    $this->repointSlotToLiveBooking($entry->speaker_id, $entry->date->toDateString());
                }
                return true;
            });
            if ($didExpire) {
                $this->offerToNextWaitlisted($entry->speaker, $entry->date);
            }
        }

        return $count;
    }

    /** Admin/speaker bulk-import of already-booked dates (old diary). */
    public function importBookedDates(Speaker $speaker, array $dates, ?string $district = null, ?User $admin = null): int
    {
        return $this->importBookedDatesWithReport($speaker, $dates, $district, $admin)['imported'];
    }

    /**
     * Import booked dates, skipping anything invalid, out of the
     * 24-month window, duplicated, or conflicting with an existing
     * pending/booked/blocked slot. Returns imported + skipped counts
     * so the UI can report honestly instead of silently overwriting.
     */
    public function importBookedDatesWithReport(Speaker $speaker, array $dates, ?string $district = null, ?User $admin = null): array
    {
        $imported = 0;
        $skipped = 0;
        $seen = [];
        foreach ($dates as $raw) {
            try {
                $date = Carbon::parse($raw)->startOfDay();
            } catch (\Throwable) {
                $skipped++;
                continue;
            }
            $key = $date->toDateString();
            if (isset($seen[$key]) || ! $this->dateIsBookable($date)) {
                $skipped++;
                continue;
            }
            $seen[$key] = true;

            $slot = ScheduleSlot::where('speaker_id', $speaker->id)
                ->whereDate('date', $key)->first();
            if ($slot && in_array($slot->status, ['pending', 'booked', 'blocked'], true)) {
                $skipped++; // Never overwrite a live slot by import.
                continue;
            }
            $this->setSlot($speaker->id, $key, [
                'status' => 'booked', 'booking_id' => null,
                'district' => $district, 'note' => 'imported',
            ]);
            $imported++;
        }
        ActivityLog::record($admin, 'schedule.imported', $speaker, [
            'count' => $imported, 'skipped' => $skipped,
        ]);

        return ['imported' => $imported, 'skipped' => $skipped];
    }

    /** Block / unblock a day (holiday, travel, illness). */
    public function setBlocked(Speaker $speaker, Carbon $date, bool $blocked, ?User $actor = null): ScheduleSlot
    {
        return DB::transaction(function () use ($speaker, $date, $blocked, $actor) {
        $slot = ScheduleSlot::where('speaker_id', $speaker->id)
            ->whereDate('date', $date->toDateString())
            ->lockForUpdate()
            ->first();

        if ($blocked && $slot && in_array($slot->status, ['booked', 'pending'], true)) {
            throw ValidationException::withMessages([
                'date' => 'বুকড বা অনুরোধ ঝুলে থাকা তারিখ বন্ধ করা যাবে না — আগে বুকিং বাতিল করতে হবে।',
            ]);
        }
        // An imported booked day has no booking behind it, so it can
        // simply be freed again; a real booking must be cancelled.
        $isImported = $slot && $slot->status === 'booked' && ! $slot->booking_id && $slot->note === 'imported';
        if (! $blocked && $slot && in_array($slot->status, ['booked', 'pending'], true) && ! $isImported) {
            throw ValidationException::withMessages([
                'date' => 'এই তারিখে বুকিং বা অনুরোধ আছে — ফাঁকা করতে হলে আগে সেটি বাতিল করতে হবে।',
            ]);
        }

        // Only a day that was actually taken (blocked, or an
        // imported booked day) is "freed" by unblocking — freeing
        // an already-free / nonexistent slot must not hand the
        // date to the waitlist.
        $freed = ! $blocked && $slot
            && ($slot->status === 'blocked' || $isImported);

        $slot = $this->setSlot($speaker->id, $date->toDateString(), [
            'status' => $blocked ? 'blocked' : 'free', 'booking_id' => null, 'note' => null,
        ]);
        ActivityLog::record($actor, $blocked ? 'schedule.blocked' : 'schedule.unblocked', $speaker, [
            'date' => $date->toDateString(),
        ]);

        if ($freed) {
            // Same as a cancellation: the freed date goes to the
            // waitlist first (24h offer hold), not to whoever
            // happens to refresh the profile.
            $this->offerToNextWaitlisted($speaker, $date->copy()->startOfDay());
            $slot = $slot->fresh();
        }

        return $slot;
        });
    }

    /**
     * Multi-events-per-day: a day's slot row carries one booking_id
     * (the latest). When that booking ends, point the slot at the
     * latest still-live booking for the same day — requested means
     * pending, confirmed means booked. If none is live, the slot
     * stays free.
     */
    private function repointSlotToLiveBooking(int $speakerId, string $date): void
    {
        $live = Booking::where('speaker_id', $speakerId)
            ->whereDate('date', $date)
            ->whereIn('status', ['requested', 'confirmed'])
            ->latest('id')
            ->first();

        if (! $live) {
            return;
        }

        $this->setSlot($speakerId, $date, [
            'status' => $live->status === 'confirmed' ? 'booked' : 'pending',
            'booking_id' => $live->id,
            'district' => $live->district,
            'note' => null,
        ]);
    }

    /**
     * Find-or-create a slot by date. updateOrCreate cannot be used
     * here: the `date` cast stores datetimes, so a plain where on the
     * date string never matches the existing row and the insert would
     * violate the (speaker_id, date) unique index.
     */
    private function setSlot(int $speakerId, string $date, array $values): ScheduleSlot
    {
        $slot = ScheduleSlot::where('speaker_id', $speakerId)
            ->whereDate('date', $date)
            ->first();
        if ($slot) {
            $slot->update($values);
            return $slot->fresh();
        }
        return ScheduleSlot::create(array_merge([
            'speaker_id' => $speakerId, 'date' => $date,
        ], $values));
    }

    private function notifySpeaker(Speaker $speaker, $notification): void
    {
        if ($speaker->user) {
            \App\Support\SafeNotify::send($speaker->user, $notification);
        }
        if ($speaker->assistant_user_id && $speaker->assistant) {
            \App\Support\SafeNotify::send($speaker->assistant, $notification);
        }
    }
}

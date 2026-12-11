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
    public function requestBooking(Speaker $speaker, User $organiser, array $data, bool $byAdmin = false): Booking
    {
        $date = Carbon::parse($data['date'])->startOfDay();

        if (! $this->dateIsBookable($date)) {
            throw ValidationException::withMessages([
                'date' => 'এই তারিখে বুকিং করা যাবে না — শুধু আজ থেকে আগামী ২৪ মাসের মধ্যে।',
            ]);
        }

        return DB::transaction(function () use ($speaker, $organiser, $data, $date, $byAdmin) {
            // Lock the slot row so two simultaneous requests cannot
            // both hold the same day.
            $slot = ScheduleSlot::where('speaker_id', $speaker->id)
                ->whereDate('date', $date->toDateString())
                ->lockForUpdate()
                ->first();

            $taken = $slot && in_array($slot->status, ['pending', 'booked', 'blocked'], true);
            if ($taken && ! ($slot->status === 'pending' && $speaker->allow_multiple_per_day)) {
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
                'status' => 'pending', 'booking_id' => $booking->id, 'district' => $data['district'] ?? null,
            ]);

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
        if ($booking->status !== 'requested') {
            throw ValidationException::withMessages([
                'booking' => 'শুধু অনুরোধের অবস্থায় থাকা বুকিং নিশ্চিত করা যায়।',
            ]);
        }

        return DB::transaction(function () use ($booking, $actor) {
            $booking->update([
                'status' => 'confirmed',
                'confirmed_at' => now(),
                'hold_expires_at' => null,
            ]);

            $this->setSlot($booking->speaker_id, $booking->date->toDateString(), [
                'status' => 'booked', 'booking_id' => $booking->id, 'district' => $booking->district,
            ]);

            app(ReminderService::class)->scheduleFor($booking);

            ActivityLog::record($actor, 'booking.confirmed', $booking);
            $booking->organiser->notify(new BookingConfirmedNotification($booking));
            $this->notifySpeaker($booking->speaker, new BookingConfirmedNotification($booking));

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
            $wasConfirmed = $booking->status === 'confirmed';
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

            $booking->organiser->notify(new BookingCancelledNotification($booking, $reason));
            $this->notifySpeaker($booking->speaker, new BookingCancelledNotification($booking, $reason));

            if ($wasConfirmed) {
                $this->offerToNextWaitlisted($booking->speaker, $booking->date);
            }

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
            DB::transaction(function () use ($booking, &$released) {
                $booking->update(['status' => 'expired', 'hold_expires_at' => null]);
                ScheduleSlot::where('speaker_id', $booking->speaker_id)
                    ->whereDate('date', $booking->date->toDateString())
                    ->where('booking_id', $booking->id)
                    ->update(['status' => 'free', 'booking_id' => null, 'district' => null]);
                // Multi-events-per-day: hand the slot to another live
                // booking for the same day, if one exists.
                $this->repointSlotToLiveBooking($booking->speaker_id, $booking->date->toDateString());
                ActivityLog::record(null, 'booking.hold_expired', $booking);
                $released++;
            });
            $this->offerToNextWaitlisted($booking->speaker, $booking->date);
        }

        return $released;
    }

    /** Offer a freed date to the first waiting organiser (24h to accept). */
    public function offerToNextWaitlisted(Speaker $speaker, Carbon $date): ?WaitlistEntry
    {
        $entry = WaitlistEntry::where('speaker_id', $speaker->id)
            ->whereDate('date', $date->toDateString())
            ->waiting()
            ->first();

        if (! $entry) {
            return null;
        }

        $entry->update([
            'status' => 'offered',
            'offered_at' => now(),
            'offered_expires_at' => now()->addHours(self::OFFER_HOURS),
        ]);
        $entry->organiser->notify(new WaitlistOfferedNotification($entry));

        return $entry;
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
            $entry->update(['status' => 'expired']);
            $count++;
            $this->offerToNextWaitlisted($entry->speaker, $entry->date);
        }

        return $count;
    }

    /** Admin bulk-import of already-booked dates (old diary -> calendar). */
    public function importBookedDates(Speaker $speaker, array $dates, ?string $district = null, ?User $admin = null): int
    {
        $count = 0;
        foreach ($dates as $raw) {
            $date = Carbon::parse($raw)->startOfDay();
            if (! $this->dateIsBookable($date) && ! $date->isFuture()) {
                continue;
            }
            $this->setSlot($speaker->id, $date->toDateString(), [
                'status' => 'booked', 'district' => $district, 'note' => 'imported',
            ]);
            $count++;
        }
        ActivityLog::record($admin, 'schedule.imported', $speaker, ['count' => $count]);

        return $count;
    }

    /** Block / unblock a day (holiday, travel, illness). */
    public function setBlocked(Speaker $speaker, Carbon $date, bool $blocked, ?User $actor = null): ScheduleSlot
    {
        $slot = ScheduleSlot::where('speaker_id', $speaker->id)
            ->whereDate('date', $date->toDateString())
            ->first();

        if ($slot && $slot->status === 'booked') {
            throw ValidationException::withMessages([
                'date' => 'বুকড তারিখ বন্ধ করা যাবে না — আগে বুকিং বাতিল করতে হবে।',
            ]);
        }

        $slot = $this->setSlot($speaker->id, $date->toDateString(), [
            'status' => $blocked ? 'blocked' : 'free', 'booking_id' => null,
        ]);
        ActivityLog::record($actor, $blocked ? 'schedule.blocked' : 'schedule.unblocked', $speaker, [
            'date' => $date->toDateString(),
        ]);

        return $slot;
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
            $speaker->user->notify($notification);
        }
        if ($speaker->assistant_user_id && $speaker->assistant) {
            $speaker->assistant->notify($notification);
        }
    }
}

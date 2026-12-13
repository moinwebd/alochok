<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\ScheduleSlot;
use App\Models\Speaker;
use App\Models\User;
use App\Notifications\DecisionNotification;
use App\Support\SafeNotify;
use Illuminate\Support\Facades\DB;

/**
 * M4: soft-deleting a speaker with live obligations.
 *
 * Safe defaults (documented for Moin):
 * - Future PENDING requests are auto-cancelled and organisers told.
 * - Future CONFIRMED bookings are NOT silently cancelled (money may
 *   have moved): organiser + admins are told the profile was removed
 *   and admin will contact them to decide.
 * - Unsent reminders stop; waitlist entries are withdrawn and
 *   organisers told; chat becomes read-only (ChatController).
 * - Premium pauses: on restore, expiry is extended by the deleted
 *   duration, so paid days are not consumed while deleted.
 * - Restore reschedules reminders for still-confirmed future
 *   bookings; cancelled pendings/waitlist entries stay cancelled.
 */
class SpeakerDeletionService
{
    public function delete(Speaker $speaker, User $admin): array
    {
        return DB::transaction(function () use ($speaker, $admin) {
            $speaker = Speaker::whereKey($speaker->id)->lockForUpdate()->firstOrFail();
            $summary = ['cancelled_pending' => 0, 'confirmed_flagged' => 0, 'waitlist_withdrawn' => 0];

            $future = Booking::where('speaker_id', $speaker->id)
                ->whereDate('date', '>=', today())
                ->whereIn('status', ['requested', 'confirmed'])
                ->lockForUpdate()->get();

            foreach ($future as $booking) {
                $booking->reminders()->whereNull('sent_at')->delete();
                if ($booking->status === 'requested') {
                    $booking->update([
                        'status' => 'cancelled',
                        'cancelled_reason' => 'বক্তার প্রোফাইল সরিয়ে ফেলা হয়েছে।',
                        'cancelled_by' => $admin->id,
                        'hold_expires_at' => null,
                    ]);
                    ScheduleSlot::where('speaker_id', $speaker->id)
                        ->whereDate('date', $booking->date->toDateString())
                        ->where('booking_id', $booking->id)
                        ->update(['status' => 'free', 'booking_id' => null, 'district' => null]);
                    $summary['cancelled_pending']++;
                    SafeNotify::send($booking->organiser, new DecisionNotification(
                        'speaker_removed_booking_cancelled',
                        'বুকিং অনুরোধ বাতিল হয়েছে',
                        $speaker->name.'-এর প্রোফাইল সরিয়ে ফেলা হয়েছে, তাই '.$booking->date->format('d M Y')
                            .' তারিখের বুকিং অনুরোধটি বাতিল করা হয়েছে। দুঃখিত — অন্য বক্তা বেছে নতুন অনুরোধ পাঠাতে পারেন।',
                        route('bookings.show', $booking->id),
                        ['booking_id' => $booking->id],
                    ));
                } else {
                    // Confirmed: flag, never silently cancel.
                    $summary['confirmed_flagged']++;
                    SafeNotify::send($booking->organiser, new DecisionNotification(
                        'speaker_removed_confirmed_booking',
                        'নিশ্চিত বুকিং নিয়ে জরুরি বার্তা',
                        $speaker->name.'-এর প্রোফাইল সরিয়ে ফেলা হয়েছে। আপনার '.$booking->date->format('d M Y')
                            .' তারিখের নিশ্চিত বুকিংটি এখনো বাতিল করা হয়নি — অ্যাডমিন শীঘ্রই আপনার সঙ্গে যোগাযোগ করে সিদ্ধান্ত জানাবেন।',
                        route('bookings.show', $booking->id),
                        ['booking_id' => $booking->id],
                    ));
                    foreach (User::where('is_admin', true)->get() as $adminUser) {
                        SafeNotify::send($adminUser, new DecisionNotification(
                            'speaker_removed_confirmed_booking',
                            'মুছে ফেলা বক্তার নিশ্চিত বুকিং — সিদ্ধান্ত দরকার',
                            $speaker->name.'-এর প্রোফাইল মুছে ফেলা হয়েছে, কিন্তু '.$booking->date->format('d M Y')
                                .' তারিখে নিশ্চিত বুকিং আছে। আয়োজকের সঙ্গে যোগাযোগ করে সিদ্ধান্ত নিন (বুকিং নিজে থেকে বাতিল করা হয়নি)।',
                            route('bookings.show', $booking->id),
                            ['booking_id' => $booking->id],
                        ));
                    }
                }
            }

            // Repoint any freed slot to a still-confirmed booking.
            foreach ($future->pluck('date')->unique() as $date) {
                $live = Booking::where('speaker_id', $speaker->id)
                    ->whereDate('date', $date->toDateString())
                    ->where('status', 'confirmed')->latest('id')->first();
                if ($live) {
                    ScheduleSlot::where('speaker_id', $speaker->id)
                        ->whereDate('date', $date->toDateString())
                        ->update(['status' => 'booked', 'booking_id' => $live->id, 'district' => $live->district, 'note' => null]);
                }
            }

            $waitlist = $speaker->waitlist()
                ->whereDate('date', '>=', today())
                ->whereIn('status', ['waiting', 'offered'])
                ->lockForUpdate()->get();
            foreach ($waitlist as $entry) {
                if ($entry->status === 'offered') {
                    ScheduleSlot::where('speaker_id', $speaker->id)
                        ->whereDate('date', $entry->date->toDateString())
                        ->where('note', 'waitlist_offer:'.$entry->id)
                        ->whereNull('booking_id')
                        ->update(['status' => 'free', 'district' => null, 'note' => null]);
                }
                $entry->update(['status' => 'cancelled', 'offered_expires_at' => null]);
                $summary['waitlist_withdrawn']++;
                SafeNotify::send($entry->organiser, new DecisionNotification(
                    'speaker_removed_waitlist_withdrawn',
                    'অপেক্ষমাণ তালিকা থেকে নাম তোলা হয়েছে',
                    $speaker->name.'-এর প্রোফাইল সরিয়ে ফেলা হয়েছে, তাই '.$entry->date->format('d M Y')
                        .' তারিখের অপেক্ষমাণ তালিকা থেকে আপনার নাম তোলা হয়েছে।',
                    route('organiser.dashboard'),
                ));
            }

            $speaker->delete();
            ActivityLog::record($admin, 'speaker.deleted', $speaker, [
                'speaker' => $speaker->name,
            ] + $summary);

            return $summary;
        });
    }

    public function restore(Speaker $speaker, User $admin): array
    {
        return DB::transaction(function () use ($speaker, $admin) {
            $speaker = Speaker::withTrashed()->whereKey($speaker->id)->lockForUpdate()->firstOrFail();
            $deletedAt = $speaker->deleted_at;
            $speaker->restore();

            // Premium pause: extend expiry by the deleted duration
            // for premium that was live when the profile was deleted.
            $extendedDays = 0;
            if ($deletedAt) {
                $deletedSeconds = max(0, $deletedAt->diffInSeconds(now()));
                foreach ($speaker->premiumRequests()
                    ->where('status', 'approved')
                    ->whereNotNull('expires_at')
                    ->where('expires_at', '>', $deletedAt)
                    ->lockForUpdate()->get() as $premium) {
                    $premium->update([
                        'expires_at' => $premium->expires_at->copy()->addSeconds($deletedSeconds),
                    ]);
                    $extendedDays = (int) ceil($deletedSeconds / 86400);
                }
            }

            // Reminders resume for still-confirmed future bookings
            // (without re-sending the confirmation notice).
            $confirmed = Booking::where('speaker_id', $speaker->id)
                ->whereDate('date', '>=', today())
                ->where('status', 'confirmed')->get();
            foreach ($confirmed as $booking) {
                app(ReminderService::class)->scheduleFor($booking);
                $booking->reminders()->where('type', 'confirmed')
                    ->whereNull('sent_at')->update(['sent_at' => now()]);
            }

            ActivityLog::record($admin, 'speaker.restored', $speaker, [
                'speaker' => $speaker->name,
                'premium_extended_days' => $extendedDays,
            ]);

            return ['premium_extended_days' => $extendedDays];
        });
    }
}

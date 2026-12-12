<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Booking;
use Illuminate\Console\Command;

/**
 * Confirmed bookings whose date has passed become "completed" so the
 * organiser can leave a review without waiting for the admin to mark
 * every event by hand.
 */
class CompletePastBookings extends Command
{
    protected $signature = 'bookings:complete-past';

    protected $description = 'Mark confirmed bookings with a past date as completed (opens reviews)';

    public function handle(): int
    {
        $bookings = Booking::where('status', 'confirmed')
            ->whereDate('date', '<', today())
            ->get();

        foreach ($bookings as $booking) {
            $booking->update(['status' => 'completed']);
            $booking->reminders()->whereNull('sent_at')->delete();
            ActivityLog::record(null, 'booking.completed', $booking, ['auto' => true]);
        }

        $this->info("Completed {$bookings->count()} past booking(s).");

        return self::SUCCESS;
    }
}

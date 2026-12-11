<?php

namespace App\Console\Commands;

use App\Services\CalendarService;
use Illuminate\Console\Command;

class ReleaseExpiredHolds extends Command
{
    protected $signature = 'bookings:release-holds';
    protected $description = 'Release booking holds older than 72 hours and offer freed dates to the waitlist.';

    public function handle(CalendarService $calendar): int
    {
        $released = $calendar->releaseExpiredHolds();
        $offers = $calendar->releaseExpiredOffers();
        $this->info("Released {$released} expired hold(s); expired {$offers} waitlist offer(s).");
        return self::SUCCESS;
    }
}

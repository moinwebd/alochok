<?php

namespace App\Console\Commands;

use App\Services\ReminderService;
use Illuminate\Console\Command;

class SendReminders extends Command
{
    protected $signature = 'reminders:send';
    protected $description = 'Send due booking reminders (in-app + email).';

    public function handle(ReminderService $reminders): int
    {
        $sent = $reminders->sendDue();
        $this->info("Sent {$sent} reminder(s).");
        return self::SUCCESS;
    }
}

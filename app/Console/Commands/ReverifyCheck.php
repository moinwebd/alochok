<?php

namespace App\Console\Commands;

use App\Models\Speaker;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Notifications\DatabaseNotification;

class ReverifyCheck extends Command
{
    protected $signature = 'speakers:reverify-check';
    protected $description = 'Flag verified speakers whose yearly re-verification is due and notify admins.';

    public function handle(): int
    {
        $due = Speaker::where('verified', true)
            ->whereNotNull('reverify_due_at')
            ->where('reverify_due_at', '<=', now())
            ->get();

        foreach ($due as $speaker) {
            foreach (User::where('is_admin', true)->get() as $admin) {
                $admin->notify(new \App\Notifications\ReverifyDueNotification($speaker));
            }
            $this->info("Re-verification due: {$speaker->name}");
        }

        $this->info("Found {$due->count()} speaker(s) due for re-verification.");
        return self::SUCCESS;
    }
}

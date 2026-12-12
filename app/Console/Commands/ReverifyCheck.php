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
            $recipients = User::where('is_admin', true)->get();
            if ($speaker->user) {
                $recipients->push($speaker->user);
            }
            foreach ($recipients as $recipient) {
                // At most one notice per speaker per recipient per
                // month — not a fresh one every single day.
                $already = $recipient->notifications()
                    ->where('type', \App\Notifications\ReverifyDueNotification::class)
                    ->where('data->speaker_id', $speaker->id)
                    ->where('created_at', '>=', now()->subDays(30))
                    ->exists();
                if (! $already) {
                    \App\Support\SafeNotify::send($recipient, new \App\Notifications\ReverifyDueNotification($speaker));
                }
            }
            $this->info("Re-verification due: {$speaker->name}");
        }

        $this->info("Found {$due->count()} speaker(s) due for re-verification.");
        return self::SUCCESS;
    }
}

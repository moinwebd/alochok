<?php

namespace App\Support;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\DB;

/**
 * Send a notification without letting a broken mail server break the
 * action that triggered it. Every notification implements
 * ShouldQueue (audit H9), so notify() only pushes jobs onto the
 * queue — the user request never waits on SMTP. Jobs are pushed
 * after the current DB transaction commits, and a failure to queue
 * is logged instead of rolling back a booking or returning a 500.
 * Delivery itself happens in the queue worker
 * (`php artisan queue:work`); failed deliveries land in failed_jobs.
 * Local dev without a worker: set QUEUE_CONNECTION=sync in .env.
 */
class SafeNotify
{
    public static function send($notifiable, Notification $notification): void
    {
        if (! $notifiable) {
            return;
        }

        $send = function () use ($notifiable, $notification) {
            try {
                $notifiable->notify($notification);
            } catch (\Throwable $e) {
                report($e);
            }
        };

        if (DB::transactionLevel() > 0) {
            DB::afterCommit($send);
        } else {
            $send();
        }
    }
}

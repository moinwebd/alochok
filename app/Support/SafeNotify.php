<?php

namespace App\Support;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\DB;

/**
 * Send a notification without letting a broken mail server break the
 * action that triggered it. Notifications go out after the current
 * DB transaction commits, and any failure (e.g. SMTP down) is logged
 * instead of rolling back a booking or returning a 500. The in-app
 * database notification is written first by Laravel's channel order.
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

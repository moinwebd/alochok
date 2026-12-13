<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Email-verification mail, queued (audit H9a): a slow SMTP server
 * must never block the registration request. The Bengali mail body
 * is registered via VerifyEmail::toMailUsing() in
 * FortifyServiceProvider and inherited here.
 */
class QueuedVerifyEmail extends VerifyEmail implements ShouldQueue
{
    use Queueable;
}

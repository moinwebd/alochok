<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Password-reset mail, queued (audit H9a). The Bengali mail body is
 * registered via ResetPassword::toMailUsing() in
 * FortifyServiceProvider and inherited here.
 */
class QueuedResetPassword extends ResetPassword implements ShouldQueue
{
    use Queueable;
}

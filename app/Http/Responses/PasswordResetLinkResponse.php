<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse as FailedPasswordResetLinkRequestResponseContract;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse as SuccessfulPasswordResetLinkRequestResponseContract;

/**
 * The response to a "forgot password" request — identical whether
 * the email exists or not.
 *
 * Fortify's default failed response returns "We can't find a user
 * with that email address", which leaks account existence. This
 * class is bound to BOTH the successful and failed response
 * contracts, so every request shows the same generic message:
 * "যদি এই ইমেইলে অ্যাকাউন্ট থাকে, পাসওয়ার্ড রিসেটের লিংক
 * পাঠানো হয়েছে।" — including throttled requests.
 */
class PasswordResetLinkResponse implements SuccessfulPasswordResetLinkRequestResponseContract, FailedPasswordResetLinkRequestResponseContract
{
    public function __construct(protected string $status = '')
    {
        //
    }

    public function toResponse($request)
    {
        $message = __('ui.auth.reset_link_sent');

        if ($request->wantsJson()) {
            return new JsonResponse(['message' => $message], 200);
        }

        return back()
            ->withInput($request->only('email'))
            ->with('status', $message);
    }
}

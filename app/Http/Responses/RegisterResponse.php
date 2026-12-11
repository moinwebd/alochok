<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;

/**
 * Role-aware post-registration redirect — mirrors LoginResponse.
 * Without this, Fortify's default RegisterResponse sends new users to
 * config('fortify.home') = '/home', a route that does not exist in this
 * app (the homepage is '/'), so a successful registration landed on
 * a 404 page. Found 11 Dec 2026 while fixing the missing
 * CreatesNewUsers binding.
 * - speaker -> speaker dashboard, organiser -> organiser dashboard
 * - anyone else -> homepage
 */
class RegisterResponse implements RegisterResponseContract
{
    public function toResponse($request)
    {
        $user = $request->user();

        if ($user?->isSpeaker()) {
            return redirect()->route('speaker.dashboard');
        }

        if ($user?->isOrganiser()) {
            return redirect()->route('organiser.dashboard');
        }

        return redirect()->route('home');
    }
}

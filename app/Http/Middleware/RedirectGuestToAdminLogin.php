<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * A guest hitting the hidden admin slug goes to the ADMIN login,
 * not the public one. This replaces auth:web in the admin route
 * group (the framework prioritises Authenticate, which would
 * redirect to the public login first); authenticated non-admins
 * still get the admin middleware's 403, and public auth is
 * untouched.
 */
class RedirectGuestToAdminLogin
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()) {
            return redirect()->guest(route('admin.login'));
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * A disabled account's existing session ends at the next request —
 * disabling must not wait for the session to expire on its own.
 */
class EnsureNotDisabled
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->isDisabled()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'আপনার অ্যাকাউন্টটি নিষ্ক্রিয় করা হয়েছে — প্রয়োজনে অ্যাডমিনের সঙ্গে যোগাযোগ করুন।',
            ]);
        }

        return $next($request);
    }
}

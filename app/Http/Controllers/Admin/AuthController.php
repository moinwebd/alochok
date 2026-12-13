<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = \App\Models\User::where('email', $credentials['email'])->first();
        // No remember-me for the admin panel (audit M12): a stolen
        // remember cookie must not become a standing admin session.
        if (! $user || ! $user->isAdmin() || ! Auth::attempt($credentials, false)) {
            throw ValidationException::withMessages([
                'email' => 'ইমেইল বা পাসওয়ার্ড ভুল, অথবা এই অ্যাকাউন্ট অ্যাডমিন নয়।',
            ]);
        }

        $request->session()->regenerate();
        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home');
    }
}

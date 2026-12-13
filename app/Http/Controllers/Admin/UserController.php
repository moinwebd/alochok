<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Minimal admin user management: list accounts, disable/enable.
 * A disabled account cannot log in (Fortify + admin login check)
 * and existing sessions are cut by EnsureNotDisabled middleware.
 * Admins and the acting admin can never be disabled here.
 */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = is_string($request->input('q')) ? trim($request->input('q')) : null;
        $users = User::when($q, fn ($query) => $query->where(fn ($w) => $w
                ->whereRaw("name like ? escape '\\'", ['%'.addcslashes($q, '%_\\').'%'])
                ->orWhereRaw("email like ? escape '\\'", ['%'.addcslashes($q, '%_\\').'%'])))
            ->orderByRaw('CASE WHEN is_admin THEN 0 ELSE 1 END')
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users', 'q'));
    }

    public function disable(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'নিজের অ্যাকাউন্ট নিষ্ক্রিয় করা যাবে না।']);
        }
        if ($user->isAdmin()) {
            return back()->withErrors(['user' => 'অ্যাডমিন অ্যাকাউন্ট এখান থেকে নিষ্ক্রিয় করা যাবে না।']);
        }
        DB::transaction(function () use ($request, $user) {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if (! $user->disabled_at) {
                $user->forceFill(['disabled_at' => now()])->save();
                ActivityLog::record($request->user(), 'user.disabled', $user, [
                    'email' => $user->email,
                ]);
            }
        });

        return back()->with('status', 'অ্যাকাউন্টটি নিষ্ক্রিয় করা হয়েছে — এই অ্যাকাউন্ট দিয়ে আর লগইন করা যাবে না।');
    }

    public function enable(Request $request, User $user)
    {
        DB::transaction(function () use ($request, $user) {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($user->disabled_at) {
                $user->forceFill(['disabled_at' => null])->save();
                ActivityLog::record($request->user(), 'user.enabled', $user, [
                    'email' => $user->email,
                ]);
            }
        });

        return back()->with('status', 'অ্যাকাউন্টটি আবার সক্রিয় করা হয়েছে।');
    }
}

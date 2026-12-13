<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\AdminGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Creates the admin account from .env (ADMIN_EMAIL / ADMIN_PASSWORD).
 * The defaults are placeholders for LOCAL testing only — in
 * production this seeder refuses to create an admin with the
 * placeholder password (audit M2) instead of silently shipping a
 * known credential.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('admin.email');
        $existing = User::where('email', $email)->first();
        if ($existing) {
            return;
        }

        $password = config('admin.password');
        if (! AdminGuard::passwordUsable($password, app()->environment())) {
            throw new RuntimeException(
                'ADMIN_PASSWORD is unset or still the placeholder — refusing to seed an admin account in production. Set a real ADMIN_PASSWORD in .env first.'
            );
        }

        $admin = User::create([
            'name' => 'Alochok Admin',
            'email' => $email,
            'password' => Hash::make($password ?: 'change-me-before-live'),
            'role' => 'speaker',
        ]);
        // is_admin / email_verified_at are not mass-assignable.
        // The admin is exempt from the email-verification gates.
        $admin->forceFill([
            'is_admin' => true,
            'email_verified_at' => now(),
        ])->save();
    }
}

<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates the admin account from .env (ADMIN_EMAIL / ADMIN_PASSWORD).
 * The defaults are placeholders for LOCAL testing only — change them
 * before any live deploy and never share them.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@alochok.com')],
            [
                'name' => 'Alochok Admin',
                'password' => Hash::make(env('ADMIN_PASSWORD', 'change-me-before-live')),
                'role' => 'speaker',
                'is_admin' => true,
            ],
        );
    }
}

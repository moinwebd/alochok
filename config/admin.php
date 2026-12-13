<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Admin panel URL path
    |--------------------------------------------------------------------------
    |
    | The admin panel does NOT live at /admin. It lives at a slug
    | set via ADMIN_PATH in .env. A random, unpredictable slug is
    | best (e.g. `openssl rand -hex 16` — 32 hex characters); any
    | URL-safe string works. The hidden URL is an extra layer only —
    | the real security is auth + admin middleware, login throttling
    | and roles (see README "Security").
    |
    | To change the admin URL later: generate a new slug, set
    | ADMIN_PATH in .env, done — no code change needed; the old URL
    | stops working immediately. NOTE: a running `php artisan
    | serve` does NOT pick up .env changes — restart the server.
    |
    | PRODUCTION: if ADMIN_PATH is unset, "admin", or the
    | .env.example placeholder, the admin routes are NOT registered
    | at all (App\Support\AdminGuard, audit M2) — the panel never
    | falls back to a guessable URL in production. The 'admin'
    | default below exists for local development only.
    */
    'path' => env('ADMIN_PATH', 'admin'),

    // Admin seed account (AdminUserSeeder). In production the
    // seeder refuses the placeholder password (audit M2).
    'email' => env('ADMIN_EMAIL', 'admin@alochok.com'),
    'password' => env('ADMIN_PASSWORD'),
];

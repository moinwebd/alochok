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
    */
    'path' => env('ADMIN_PATH', 'admin'),
];

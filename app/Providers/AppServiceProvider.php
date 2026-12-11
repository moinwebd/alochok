<?php

namespace App\Providers;

use Illuminate\Support\Facades\App;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Bengali-first: the session locale wins, then the cookie,
        // then the app default (bn). Only bn/en are accepted.
        // Guarded: artisan commands that boot before APP_KEY exists
        // (e.g. key:generate) must not crash on session/cookie access.
        try {
            $locale = session('locale', request()->cookie('locale', config('app.locale')));
        } catch (\Throwable) {
            $locale = config('app.locale');
        }
        if (in_array($locale, ['bn', 'en'], true)) {
            App::setLocale($locale);
        }
    }
}

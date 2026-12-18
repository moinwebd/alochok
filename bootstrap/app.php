<?php

use Illuminate\Foundation\Application;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withProviders([
        App\Providers\FortifyServiceProvider::class,
    ])
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function (Schedule $schedule) {
        $schedule->command('bookings:release-holds')->everyFifteenMinutes();
        $schedule->command('bookings:complete-past')->dailyAt('01:00');
        $schedule->command('reminders:send')->everyFifteenMinutes()->withoutOverlapping();
        $schedule->command('speakers:reverify-check')->dailyAt('06:00');
        // Privacy promise: purge NID/certificate images 30 days
        // after the verification decision.
        $schedule->command('verification:purge-documents')->dailyAt('04:00')->withoutOverlapping();
        // Local backup (audit C2); offsite destination pending.
        $schedule->command('alochok:backup')->dailyAt('03:30')->withoutOverlapping();
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->web(append: [\App\Http\Middleware\EnsureNotDisabled::class]);
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'speaker.manager' => \App\Http\Middleware\EnsureSpeakerManager::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

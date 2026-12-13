<?php

namespace App\Support;

/**
 * Production hardening for the hidden admin slug (audit M2).
 *
 * Locally the fallback slug keeps development working. In
 * production an unset / placeholder / literally-"admin" slug must
 * never silently expose the panel at a guessable URL: the admin
 * routes are simply not registered and an error is logged.
 */
class AdminGuard
{
    /** Slugs that must never serve the admin panel in production. */
    public const PLACEHOLDER_SLUGS = [
        '',
        'admin',
        'change-me-to-a-random-24-char-slug',
    ];

    public static function slugUsable(?string $slug, string $environment): bool
    {
        if ($environment !== 'production') {
            return filled($slug);
        }

        $slug = trim((string) $slug);

        return $slug !== ''
            && ! in_array($slug, self::PLACEHOLDER_SLUGS, true)
            && ! str_starts_with($slug, 'change-me');
    }

    /** Placeholder admin passwords that must not seed production. */
    public static function passwordUsable(?string $password, string $environment): bool
    {
        if ($environment !== 'production') {
            return true;
        }

        return filled($password) && $password !== 'change-me-before-live';
    }
}

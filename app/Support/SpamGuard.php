<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;

/**
 * Lightweight anti-spam for public forms (19 Dec 2026, after a bot
 * posted "Dear http://… Administrator" through the contact form).
 * No external captcha: a signed time-trap plus link/phrase checks
 * that a real Bengali message should never trip.
 */
class SpamGuard
{
    /** A person needs at least this long to fill the form. */
    public const MIN_FILL_SECONDS = 3;

    /** Older than this, the form is stale — ask for a fresh submit. */
    public const MAX_FORM_AGE_SECONDS = 7200;

    /**
     * Known spam phrases (lowercase). Kept narrow and English-only
     * so genuine Bengali messages are never caught.
     */
    private const SPAM_PHRASES = [
        'dear administrator',
        'dear admin',
        'seo service',
        'seo services',
        'backlink',
        'link building',
        'guest post',
        'buy followers',
        'free followers',
        'crypto',
        'casino',
        'viagra',
        'lottery winner',
        'make money online',
        'investment opportunity',
        'adult dating',
    ];

    /** Signed hidden-field value marking when the form was rendered. */
    public static function timestampField(?int $timestamp = null): string
    {
        return Crypt::encryptString((string) ($timestamp ?? now()->timestamp));
    }

    /**
     * True when the signed timestamp is genuine and the form was
     * filled at a human pace (not instantly, not hours stale).
     */
    public static function timestampIsHuman(?string $value): bool
    {
        if (! $value) {
            return false;
        }

        try {
            $renderedAt = (int) Crypt::decryptString($value);
        } catch (\Throwable) {
            return false;
        }

        $age = now()->timestamp - $renderedAt;

        return $age >= self::MIN_FILL_SECONDS && $age <= self::MAX_FORM_AGE_SECONDS;
    }

    /**
     * Links in a contact message are a spam hallmark here — even a
     * fraud report can describe the fake page without pasting its
     * URL. Bare domains without a path (e.g. mentioning
     * facebook.com) are allowed.
     */
    public static function containsLink(string $text): bool
    {
        return (bool) preg_match(
            '~(https?://|www\.)|\b[a-z0-9-]+\.(?:com|net|org|info|biz|xyz|top|online|site|click|link)/\S*~i',
            $text
        );
    }

    public static function containsSpamPhrase(string $text): bool
    {
        $lower = mb_strtolower($text);

        foreach (self::SPAM_PHRASES as $phrase) {
            if (str_contains($lower, $phrase)) {
                return true;
            }
        }

        return false;
    }
}

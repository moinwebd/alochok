<?php

namespace App\Observers;

use App\Models\PremiumRequest;
use App\Models\Speaker;
use App\Support\DirectoryCache;

/**
 * Keeps the cached directory ranking honest (audit H8): any speaker
 * change that could affect visibility, score or the premium strip —
 * publish/unpublish, verify, profile completion edits, soft-delete,
 * restore — and any premium-request change bumps the cache version,
 * so the next directory/home request re-scores immediately instead
 * of waiting out the five-minute TTL.
 *
 * Registered in AppServiceProvider for Speaker and PremiumRequest.
 * Kept in its own file so model files stay untouched.
 */
class SpeakerDirectoryCacheObserver
{
    public function saved(Speaker|PremiumRequest $model): void
    {
        if ($model instanceof Speaker && $this->onlyViewCountChanged($model)) {
            // Profile views bump views_count on every visit; that
            // must not invalidate the ranking cache each time. The
            // view component of the score refreshes within the TTL.
            return;
        }

        DirectoryCache::bumpVersion();
    }

    public function deleted(Speaker|PremiumRequest $model): void
    {
        DirectoryCache::bumpVersion();
    }

    public function restored(Speaker $model): void
    {
        DirectoryCache::bumpVersion();
    }

    public function forceDeleted(Speaker|PremiumRequest $model): void
    {
        DirectoryCache::bumpVersion();
    }

    private function onlyViewCountChanged(Speaker $speaker): bool
    {
        $changed = array_keys($speaker->getChanges());

        return $changed !== []
            && array_diff($changed, ['views_count', 'updated_at']) === [];
    }
}

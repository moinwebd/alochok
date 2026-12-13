<?php

namespace App\Support;

use App\Models\Speaker;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Short-lived cache for the fair directory ranking (audit H8).
 *
 * Ranking scores every matching speaker in PHP (profile completeness
 * reuses the exact dashboard logic), so the expensive part is loading
 * and scoring the whole matching set on every request. This caches
 * only the resulting ranked ID list (plus the premium-strip IDs) for
 * five minutes, keyed by:
 *   - a version counter bumped whenever a speaker or premium request
 *     changes (see SpeakerDirectoryCacheObserver), so publish /
 *     unpublish / verify / premium / delete / restore / profile edits
 *     show up immediately, and
 *   - the filter signature and the calendar date, so the daily
 *     rotation among equals still turns over at midnight.
 *
 * Score inputs that change without a speaker save (new booking,
 * review, question, slot) are picked up within the five-minute TTL.
 * Ranking semantics are untouched: DirectoryRanking still decides
 * the order exactly as before; this only memoises its output.
 * Hydration re-queries just the IDs being shown, so card data
 * (photo, fee, premium state) is always fresh.
 */
class DirectoryCache
{
    public const TTL_SECONDS = 300;

    private const VERSION_KEY = 'directory-ranking:version';

    /** Invalidate every cached ranking (next request re-scores). */
    public static function bumpVersion(): void
    {
        Cache::forever(self::VERSION_KEY, self::version() + 1);
    }

    public static function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 0);
    }

    /**
     * Ranked speaker IDs for a directory-style query.
     *
     * @param  string  $context  cache namespace, e.g. "directory", "home", "free-on-date"
     * @param  array<string, mixed>  $signature  normalised filter values
     * @param  Closure(): (Builder|Collection)  $query  builds the matching-speaker query (ranking data included),
     *        or returns the already-filtered collection (e.g. daily-cap filter, audit M5)
     * @return array{ids: array<int, int>, premium_ids: array<int, int>}
     */
    public static function rankedIds(string $context, array $signature, Closure $query): array
    {
        ksort($signature);
        $key = 'directory-ranking:'.self::version().':'.$context.':'
            .today()->toDateString().':'.md5(json_encode($signature));

        return Cache::remember($key, self::TTL_SECONDS, function () use ($query) {
            $matching = $query();
            $ranked = DirectoryRanking::sort($matching instanceof Collection ? $matching : $matching->get());

            return [
                'ids' => $ranked->pluck('id')->map(fn ($id) => (int) $id)->all(),
                // Premium strip: guaranteed labelled placement, gated
                // by the basic quality gate, daily-rotating order.
                'premium_ids' => DirectoryRanking::sortPremiumStrip(
                    $ranked->filter(fn (Speaker $speaker) => DirectoryRanking::premiumStripEligible($speaker))
                )->take(4)->pluck('id')->map(fn ($id) => (int) $id)->all(),
            ];
        });
    }

    /**
     * Generic five-minute cache under the same version counter, for
     * the small directory/home side data (district/division lists,
     * stats, discovery rails). Speaker/premium changes bump the
     * version, so visibility changes show immediately; other inputs
     * (a newly approved review in the rail) refresh within the TTL.
     */
    public static function remember(string $context, Closure $callback): mixed
    {
        $key = 'directory-ranking:'.self::version().':'.$context.':'.today()->toDateString();

        return Cache::remember($key, self::TTL_SECONDS, $callback);
    }

    /**
     * Load speakers for the given IDs (card data + ranking
     * aggregates), returned in exactly the ID order given. IDs whose
     * speaker no longer qualifies (unpublished/deleted between cache
     * build and hydration) drop out instead of leaking.
     *
     * @param  array<int, int>  $ids
     * @return Collection<int, Speaker>
     */
    public static function hydrate(array $ids): Collection
    {
        if ($ids === []) {
            return collect();
        }

        $speakers = DirectoryRanking::withRankingData(
            Speaker::published()->verified()->with(['district', 'division'])
        )->whereIn('id', $ids)->get()->keyBy('id');

        return collect($ids)
            ->map(fn ($id) => $speakers->get($id))
            ->filter()
            ->values();
    }
}

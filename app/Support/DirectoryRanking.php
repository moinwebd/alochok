<?php

namespace App\Support;

use App\Models\Speaker;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Fair, requirements-based directory ranking (Moin's rule, 12 Dec 2026):
 * no profile permanently stays at the top. Fulfilling requirements moves
 * a profile up; letting them lapse drops it back down.
 *
 * Score (0–100, real data only):
 *   - Profile completeness .... 40 × (filled fields / 12, see
 *                               Speaker::profileCompletion)
 *   - Recent activity ......... 30 × 0.5^(days since last activity / 45)
 *                               Last activity = newest of profile update,
 *                               booking activity, question activity.
 *                               Half-life 45 days, so a stale profile
 *                               steadily sinks; staying active is what
 *                               keeps a profile up.
 *   - Genuine engagement ...... 20 = confirmed/completed bookings
 *                               (10, capped at 10 bookings)
 *                               + approved reviews (6 × average/5,
 *                               scaled by review count up to 5)
 *                               + profile views (4, log-scaled,
 *                               full at ~1000 views)
 *   - Availability ............ 10 × (free share of the next 90 days;
 *                               booked/blocked days reduce it)
 *
 * Premium buys NO points in the main list. Paid visibility lives in the
 * clearly labelled premium strip (guaranteed placement while the basic
 * quality gate below is met); the main list order is earned the same
 * way by everyone.
 *
 * Ordering: real speakers before sample profiles (samples are demo
 * content, never presented as top real speakers), then score rounded
 * to a whole-point bucket, then a daily-rotating deterministic
 * tiebreak (hash of speaker id + date) so equals change places day to
 * day. The order is stable within a day, so pagination never repeats
 * or skips anyone.
 */
class DirectoryRanking
{
    public const COMPLETENESS_POINTS = 40;

    public const ACTIVITY_POINTS = 30;

    public const ACTIVITY_HALF_LIFE_DAYS = 45;

    public const BOOKING_POINTS = 10;

    public const REVIEW_POINTS = 6;

    public const VIEW_POINTS = 4;

    public const AVAILABILITY_POINTS = 10;

    public const AVAILABILITY_WINDOW_DAYS = 90;

    /**
     * Basic quality gate for the paid premium strip. This is NOT a
     * competition: any premium profile that is published, verified and
     * has these basics filled in is guaranteed strip placement for the
     * whole paid period. Missing basics only pause the placement until
     * they are filled in.
     *
     * @return array<string, bool> label => filled
     */
    public static function premiumBasics(Speaker $speaker): array
    {
        return [
            'প্রোফাইল ছবি' => filled($speaker->photo_path),
            'সংক্ষিপ্ত জীবনী' => filled($speaker->bio),
            'বিষয়' => ! empty($speaker->topics),
            'ফি-এর ধরন' => filled($speaker->fee_type),
        ];
    }

    /** @return array<int, string> labels of the missing basics */
    public static function premiumBasicsMissing(Speaker $speaker): array
    {
        return array_keys(array_filter(
            self::premiumBasics($speaker),
            fn ($filled) => ! $filled
        ));
    }

    /**
     * H5 purchase/approval gate: everything that must hold before
     * premium money is taken or approved — published, verified,
     * not sample, not soft-deleted, plus the strip basics.
     *
     * @return array<int, string> Bengali labels of what is missing
     */
    public static function premiumEligibilityMissing(Speaker $speaker): array
    {
        $missing = [];
        if ($speaker->trashed()) {
            $missing[] = 'প্রোফাইল মুছে ফেলা হয়েছে';
        }
        if ($speaker->is_sample) {
            $missing[] = 'নমুনা প্রোফাইল (আসল বক্তা নন)';
        }
        if ($speaker->status !== 'published') {
            $missing[] = 'প্রোফাইল প্রকাশিত নয়';
        }
        if (! $speaker->verified) {
            $missing[] = 'পরিচয় যাচাই সম্পন্ন নয়';
        }

        return array_merge($missing, self::premiumBasicsMissing($speaker));
    }

    public static function premiumStripEligible(Speaker $speaker): bool
    {
        return $speaker->status === 'published'
            && $speaker->verified
            && ! $speaker->is_sample
            && $speaker->isPremium()
            && self::premiumBasicsMissing($speaker) === [];
    }

    /**
     * Add the aggregates score() needs, so ranking a page of speakers
     * stays a constant number of queries.
     */
    public static function withRankingData(Builder $query): Builder
    {
        return $query
            ->withCount([
                'approvedReviews',
                'premiumRequests as active_premium_requests_count' => fn (Builder $q) => $q
                    ->where('status', 'approved')
                    ->where('expires_at', '>', now()),
                'bookings as confirmed_bookings_count' => fn (Builder $q) => $q
                    ->whereIn('status', ['confirmed', 'completed']),
                'slots as taken_days_count' => fn (Builder $q) => $q
                    ->whereIn('status', ['booked', 'blocked'])
                    ->whereDate('date', '>=', today())
                    ->whereDate('date', '<', today()->addDays(self::AVAILABILITY_WINDOW_DAYS)),
            ])
            ->withAvg('approvedReviews', 'rating')
            ->withMax('bookings as last_booking_activity_at', 'updated_at')
            ->withMax('questions as last_question_activity_at', 'created_at');
    }

    /** Requirements score, 0–100. See the class docblock. */
    public static function score(Speaker $speaker, ?Carbon $onDate = null): float
    {
        $onDate ??= now();

        $completeness = self::COMPLETENESS_POINTS
            * $speaker->profileCompletion()['percent'] / 100;

        $lastActivity = collect([
            $speaker->updated_at,
            $speaker->last_booking_activity_at ? Carbon::parse($speaker->last_booking_activity_at) : null,
            $speaker->last_question_activity_at ? Carbon::parse($speaker->last_question_activity_at) : null,
        ])->filter()->max();
        $daysSinceActivity = $lastActivity
            ? max(0, $lastActivity->diffInDays($onDate))
            : 3650;
        $activity = self::ACTIVITY_POINTS
            * pow(0.5, $daysSinceActivity / self::ACTIVITY_HALF_LIFE_DAYS);

        $bookings = self::BOOKING_POINTS
            * min((int) ($speaker->confirmed_bookings_count ?? 0), 10) / 10;

        $reviewCount = (int) ($speaker->approved_reviews_count ?? 0);
        $reviewAverage = (float) ($speaker->approved_reviews_avg_rating ?? 0);
        $reviews = $reviewCount > 0
            ? self::REVIEW_POINTS * ($reviewAverage / 5) * min($reviewCount, 5) / 5
            : 0;

        $views = self::VIEW_POINTS
            * min(log10((int) $speaker->views_count + 1) / 3, 1);

        $takenDays = min((int) ($speaker->taken_days_count ?? 0), self::AVAILABILITY_WINDOW_DAYS);
        $availability = self::AVAILABILITY_POINTS
            * (1 - $takenDays / self::AVAILABILITY_WINDOW_DAYS);

        return $completeness + $activity + $bookings + $reviews + $views + $availability;
    }

    /**
     * Sort speakers by the fair ranking for the given day.
     *
     * @param  Collection<int, Speaker>  $speakers
     * @return Collection<int, Speaker>
     */
    public static function sort(Collection $speakers, ?Carbon $onDate = null): Collection
    {
        $onDate ??= now();
        $day = $onDate->toDateString();

        return $speakers
            ->sortBy([
                fn (Speaker $a, Speaker $b) => ((int) $a->is_sample) <=> ((int) $b->is_sample),
                fn (Speaker $a, Speaker $b) => round(self::score($b, $onDate)) <=> round(self::score($a, $onDate)),
                // Daily rotation among equals: deterministic within the
                // day (stable pagination), different tomorrow.
                fn (Speaker $a, Speaker $b) => crc32($a->id.'|'.$day) <=> crc32($b->id.'|'.$day),
                fn (Speaker $a, Speaker $b) => $a->id <=> $b->id,
            ])
            ->values();
    }

    /**
     * Premium strip order: every eligible premium profile is in;
     * only the order rotates daily so none is always first.
     *
     * @param  Collection<int, Speaker>  $speakers  already eligibility-filtered
     * @return Collection<int, Speaker>
     */
    public static function sortPremiumStrip(Collection $speakers, ?Carbon $onDate = null): Collection
    {
        $day = ($onDate ?? now())->toDateString();

        return $speakers
            ->sortBy([
                fn (Speaker $a, Speaker $b) => crc32('premium|'.$a->id.'|'.$day) <=> crc32('premium|'.$b->id.'|'.$day),
                fn (Speaker $a, Speaker $b) => $a->id <=> $b->id,
            ])
            ->values();
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Division;
use App\Models\Review;
use App\Models\Speaker;
use App\Support\DirectoryCache;
use App\Support\DirectoryRanking;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class SpeakerController extends Controller
{
    public function index(Request $request)
    {
        [$districts, $divisions] = DirectoryCache::remember('places', fn () => [
            District::orderBy('name')->get(),
            Division::orderBy('name')->get(),
        ]);
        $categories = Speaker::CATEGORIES;
        $feeTypes = Speaker::FEE_TYPES;

        // The visible directory form submits single values, exactly
        // like the previous layout. Array values from shared links
        // (category[]=...&topic[]=...) are still accepted, as are
        // division/online parameters with no visible control. Every
        // value is validated against a known list / real row;
        // anything else is ignored rather than causing an error.
        $selectedCategories = $this->stringList(
            $request->input('category', $request->input('categories')),
            array_keys(Speaker::CATEGORIES)
        );
        $allTopics = [];
        foreach (array_keys(Speaker::CATEGORIES) as $categoryKey) {
            $allTopics += Speaker::topicsForCategory($categoryKey);
        }
        $selectedTopics = $this->stringList(
            $request->input('topic', $request->input('topics')),
            array_keys($allTopics)
        );
        $queryText = is_string($request->input('q')) ? trim($request->input('q')) : '';
        $queryText = mb_substr($queryText, 0, 100);
        $districtId = $this->existingId($request->input('district'), $districts->pluck('id')->all());
        $divisionId = $this->existingId($request->input('division'), $divisions->pluck('id')->all());
        $feeType = is_string($request->input('fee_type')) && isset($feeTypes[$request->input('fee_type')])
            ? $request->input('fee_type')
            : null;
        $onlineOnly = in_array($request->input('online'), [1, '1', true, 'true', 'on'], true);
        $date = $this->parseDate($request->input('date'));
        if ($date && ($date->lt(today()) || $date->gt(today()->addMonths(24)->endOfMonth()))) {
            $date = null;
        }

        $filters = [
            'q' => $queryText,
            'categories' => $selectedCategories,
            'topics' => $selectedTopics,
            'district_id' => $districtId,
            'division_id' => $divisionId,
            'fee_type' => $feeType,
            'online' => $onlineOnly,
            'date' => $date?->toDateString(),
        ];
        $filterQuery = $this->filterQuery($filters);

        // Fair requirements-based ranking (see DirectoryRanking):
        // nobody is pinned at the top — completeness, recent
        // activity, genuine engagement and availability decide, and
        // equals rotate daily. Premium buys no main-list points; its
        // paid placement is the labelled premium strip below.
        // The ranked ID list is cached for five minutes per filter
        // signature + date (DirectoryCache, audit H8) and invalidated
        // immediately when a speaker/premium record changes; only
        // the speakers actually shown are loaded per request.
        $rankedData = DirectoryCache::rankedIds('directory', $filters, function () use (
            $selectedCategories, $queryText, $selectedTopics, $districtId,
            $divisionId, $feeType, $onlineOnly, $date
        ) {
            $query = $this->directorySpeakerQuery();

            if ($selectedCategories !== []) {
                $query->whereIn('category', $selectedCategories);
            }
            if ($queryText !== '') {
                $query->search($queryText);
            }
            if ($selectedTopics !== []) {
                $query->where(function (Builder $topicQuery) use ($selectedTopics) {
                    foreach ($selectedTopics as $topic) {
                        $topicQuery->orWhereJsonContains('topics', $topic);
                    }
                });
            }
            if ($districtId) {
                $query->where('district_id', $districtId);
            }
            if ($divisionId) {
                $query->where('division_id', $divisionId);
            }
            if ($feeType) {
                $query->where('fee_type', $feeType);
            }
            if ($onlineOnly) {
                $query->where('online_available', true);
            }
            // "Who is free on this date" (audit M5): blocked /
            // imported-booked excludes at any cap; live capacity
            // (requested+confirmed vs the speaker's daily cap) is
            // filtered in PHP below.
            if ($date) {
                $query->whereDoesntHave('slots', function ($q) use ($date) {
                    $q->whereDate('date', $date->toDateString())
                        ->where(function ($q) {
                            $q->where('status', 'blocked')
                                ->orWhere(fn ($q) => $q->where('status', 'booked')->whereNull('booking_id'));
                        });
                })->withCount(['bookings as live_on_date_count' => fn ($q) => $q
                    ->whereDate('date', $date->toDateString())
                    ->whereIn('status', ['requested', 'confirmed'])]);
            }

            $matching = $query->get();
            if ($date) {
                $matching = $matching->filter(
                    fn (Speaker $sp) => (int) ($sp->live_on_date_count ?? 0) < $sp->effectiveDailyCap()
                )->values();
            }

            return $matching;
        });
        // Hydrate the page and the premium strip in one query.
        $page = max(1, (int) $request->input('page', 1));
        $pageIds = array_slice($rankedData['ids'], ($page - 1) * 12, 12);
        $hydrated = DirectoryCache::hydrate(
            array_values(array_unique(array_merge($pageIds, $rankedData['premium_ids'])))
        )->keyBy('id');
        $speakers = (new LengthAwarePaginator(
            collect($pageIds)->map(fn ($id) => $hydrated->get($id))->filter()->values(),
            count($rankedData['ids']),
            12,
            $page,
            ['path' => $request->url()]
        ))->appends($filterQuery);

        // Premium strip: guaranteed labelled placement at the top of
        // the directory for the whole paid period, gated only by the
        // basic quality gate (published + verified + photo/bio/
        // topics/fee filled). Order inside the strip rotates daily.
        $premiumSpeakers = collect($rankedData['premium_ids'])
            ->map(fn ($id) => $hydrated->get($id))->filter()->values();

        $topicGroups = [];
        foreach (array_keys(Speaker::CATEGORIES) as $categoryKey) {
            $topicGroups[$categoryKey] = Speaker::topicsForCategory($categoryKey);
        }

        // Subject options follow the selected category (Islamic by
        // default, as on the previous page). A selected topic from
        // a shared link is always present so it can show selected.
        $topics = [];
        $topicCategoryKeys = $selectedCategories !== []
            ? $selectedCategories
            : ($selectedTopics !== [] ? array_keys(Speaker::CATEGORIES) : ['islamic']);
        foreach ($topicCategoryKeys as $categoryKey) {
            $topics += $topicGroups[$categoryKey];
        }
        foreach ($selectedTopics as $topic) {
            if (isset($allTopics[$topic]) && ! isset($topics[$topic])) {
                $topics[$topic] = $allTopics[$topic];
            }
        }

        $stats = DirectoryCache::remember('directory-stats', function () {
            $statsRow = Speaker::published()->verified()
                ->selectRaw('count(*) as total, count(distinct district_id) as districts, count(distinct category) as categories')
                ->first();

            return [
                'total' => (int) ($statsRow->total ?? 0),
                'districts' => (int) ($statsRow->districts ?? 0),
                'categories' => (int) ($statsRow->categories ?? 0),
            ];
        });

        // Discovery rails belong to the unfiltered first page;
        // filtered results should contain only matching speakers,
        // so they are not even queried there. Popular / recent /
        // reviews use genuine records only and exclude sample
        // profiles. With samples alone these stay empty, so the
        // Blade sections are not rendered at all.
        $showDiscoverySections = $filterQuery === [] && $speakers->currentPage() === 1;
        [$popularSpeakers, $recentSpeakers, $directoryReviews] = $showDiscoverySections
            ? DirectoryCache::remember('directory-discovery', fn () => [
                $this->directorySpeakerQuery()
                    ->where('is_sample', false)
                    ->where(function (Builder $q) {
                        $q->where('views_count', '>', 0)
                            ->orWhereHas('bookings', fn (Builder $bookingQuery) => $bookingQuery->whereIn('status', ['confirmed', 'completed']));
                    })
                    ->orderByDesc('confirmed_bookings_count')
                    ->orderByDesc('views_count')
                    ->orderBy('name')
                    ->take(4)
                    ->get(),
                $this->directorySpeakerQuery()
                    ->where('is_sample', false)
                    ->latest('created_at')
                    ->latest('id')
                    ->take(4)
                    ->get(),
                Review::approved()
                    // Review->speaker is withTrashed (history stays
                    // readable), so exclude soft-deleted speakers
                    // explicitly here.
                    ->whereHas('speaker', fn (Builder $q) => $q->published()->verified()->where('is_sample', false)->whereNull('speakers.deleted_at'))
                    ->with(['speaker.district', 'speaker.division', 'organiser'])
                    ->latest()
                    ->take(6)
                    ->get(),
            ])
            : [collect(), collect(), collect()];

        return view('speakers.index', [
            'speakers' => $speakers,
            'districts' => $districts,
            'categories' => $categories,
            'topicGroups' => $topicGroups,
            'topics' => $topics,
            'feeTypes' => $feeTypes,
            'filters' => $filters,
            'stats' => $stats,
            'premiumSpeakers' => $premiumSpeakers,
            'popularSpeakers' => $popularSpeakers,
            'recentSpeakers' => $recentSpeakers,
            'directoryReviews' => $directoryReviews,
            'showDiscoverySections' => $showDiscoverySections,
            'faqs' => $this->directoryFaqs(),
            // Backwards-compatible name for any older partials.
            'category' => $selectedCategories[0] ?? null,
        ]);
    }

    /** Branded OG share image (photo + Alochok logo), cached on disk. */
    public function ogImage(Speaker $speaker)
    {
        abort_unless($speaker->status === 'published' && $speaker->verified, 404);

        $path = \App\Support\SpeakerOgImage::path($speaker);

        return response()->file(
            \Illuminate\Support\Facades\Storage::disk('public')->path($path),
            [
                'Content-Type' => 'image/jpeg',
                'Cache-Control' => 'public, max-age=86400',
            ]
        );
    }

    public function show(Speaker $speaker, Request $request)
    {
        abort_unless($speaker->status === 'published' && $speaker->verified, 404);

        // AJAX month navigation (app.js) asks for the calendar
        // partial only. It is the same public data as the page,
        // and it must not inflate the profile view count.
        $fragment = $request->header('X-Calendar-Fragment') !== null
            || $request->input('fragment') === 'calendar';
        if (! $fragment) {
            $this->countProfileView($speaker, $request);
        }

        [$month, $slots, $partialDates] = $this->profileCalendarData($speaker, $request->input('month'));

        if ($fragment) {
            return view('partials.calendar', [
                'month' => $month, 'slots' => $slots, 'speaker' => $speaker,
                'linkBooking' => true, 'partialDates' => $partialDates,
                'calendarBaseUrl' => route('speakers.show', $speaker->slug),
            ]);
        }

        $reviews = $speaker->approvedReviews()->with('organiser')->latest()->take(10)->get();
        $publishedQuestions = $speaker->publishedQuestions()->with('asker')->latest()->take(10)->get();

        return view('speakers.show', compact('speaker', 'month', 'slots', 'reviews', 'publishedQuestions', 'partialDates'));
    }

    /**
     * One month of public calendar data (24-month window),
     * shared by the profile page and its AJAX fragment.
     *
     * @return array{0: Carbon, 1: \Illuminate\Support\Collection, 2: array}
     */
    private function profileCalendarData(Speaker $speaker, $monthInput): array
    {
        $month = ($this->parseDate($monthInput) ?? today())->startOfMonth();
        $max = today()->addMonths(24)->startOfMonth();
        if ($month->greaterThan($max)) {
            $month = $max;
        }
        if ($month->lessThan(today()->startOfMonth())) {
            $month = today()->startOfMonth();
        }

        $slots = $speaker->slots()
            ->whereDate('date', '>=', $month->toDateString())
            ->whereDate('date', '<=', $month->copy()->endOfMonth()->toDateString())
            ->get()->keyBy(fn ($s) => $s->date->toDateString());
        $partialDates = [];
        if ($speaker->effectiveDailyCap() > 1) {
            $liveByDate = $speaker->bookings()
                ->whereDate('date', '>=', $month->toDateString())
                ->whereDate('date', '<=', $month->copy()->endOfMonth()->toDateString())
                ->whereIn('status', ['requested', 'confirmed'])
                ->get()->groupBy(fn ($b) => $b->date->toDateString());
            foreach ($liveByDate as $key => $rows) {
                if ($rows->count() < $speaker->effectiveDailyCap()) {
                    $partialDates[$key] = $rows->count();
                }
            }
        }

        return [$month, $slots, $partialDates];
    }

    public function freeOnDate(Request $request)
    {
        $date = $this->parseDate($request->input('date')) ?? today();
        // Clamp into the bookable window: no past dates, max 24 months.
        $date = $date->copy()->startOfDay()
            ->max(today())
            ->min(today()->addMonths(24)->endOfMonth());
        $category = $request->input('category');
        if (! is_string($category) || ! isset(Speaker::CATEGORIES[$category])) {
            $category = null;
        }
        // Same fair ranking as the directory: requirements decide,
        // equals rotate daily, premium buys no position here.
        // Ranked IDs cached per date + category (DirectoryCache).
        $rankedData = DirectoryCache::rankedIds(
            'free-on-date',
            ['date' => $date->toDateString(), 'category' => $category],
            function () use ($category, $date) {
                // Blocked / imported-booked excludes at any cap;
                // live capacity vs daily cap filtered in PHP (M5).
                $matching = DirectoryRanking::withRankingData(
                    Speaker::published()->verified()->with(['district', 'division'])
                )
                    ->when($category, fn ($q) => $q->where('category', $category))
                    ->whereDoesntHave('slots', function ($q) use ($date) {
                        $q->whereDate('date', $date->toDateString())
                            ->where(function ($q) {
                                $q->where('status', 'blocked')
                                    ->orWhere(fn ($q) => $q->where('status', 'booked')->whereNull('booking_id'));
                            });
                    })
                    ->withCount(['bookings as live_on_date_count' => fn ($q) => $q
                        ->whereDate('date', $date->toDateString())
                        ->whereIn('status', ['requested', 'confirmed'])])
                    ->get();

                return $matching->filter(
                    fn (Speaker $sp) => (int) ($sp->live_on_date_count ?? 0) < $sp->effectiveDailyCap()
                )->values();
            }
        );
        $speakers = $this->paginateRanked(
            $rankedData['ids'],
            $request,
            array_filter([
                'date' => $date->toDateString(),
                'category' => $category,
            ])
        );

        $categories = Speaker::CATEGORIES;

        return view('speakers.free-on-date', compact('speakers', 'date', 'categories', 'category'));
    }

    /**
     * views_count honesty (low): owner/assistant and admins do not
     * inflate it, obvious bots do not count, one session counts at
     * most once per speaker per day.
     */
    private function countProfileView(Speaker $speaker, Request $request): void
    {
        $user = $request->user();
        if ($user && ($user->isAdmin() || $user->managesSpeaker($speaker))) {
            return;
        }
        $ua = (string) $request->userAgent();
        if ($ua === '' || preg_match('/bot|crawl|spider|slurp|preview|monitor|curl|wget|python-requests/i', $ua)) {
            return;
        }
        $key = 'viewed_speaker_'.$speaker->id.'_'.today()->toDateString();
        if ($request->session()->has($key)) {
            return;
        }
        $request->session()->put($key, true);
        $speaker->increment('views_count');
    }

    /**
     * Public directory speakers with everything the card needs in
     * eager-loaded form: place, premium state and review aggregate.
     */
    private function directorySpeakerQuery(): Builder
    {
        return DirectoryRanking::withRankingData(
            Speaker::published()->verified()->with(['district', 'division'])
        );
    }

    /**
     * Paginate ranked speaker IDs (12 per page), hydrating only the
     * current page and preserving the active filters in page links.
     *
     * @param  array<int, int>  $rankedIds
     */
    private function paginateRanked(array $rankedIds, Request $request, array $filterQuery): LengthAwarePaginator
    {
        $page = max(1, (int) $request->input('page', 1));
        $pageIds = array_slice($rankedIds, ($page - 1) * 12, 12);

        return (new LengthAwarePaginator(
            DirectoryCache::hydrate($pageIds),
            count($rankedIds),
            12,
            $page,
            ['path' => $request->url()]
        ))->appends($filterQuery);
    }

    /** Normalise a scalar-or-array filter to known string values. */
    private function stringList($value, array $allowed): array
    {
        if (is_string($value) || is_numeric($value)) {
            $value = [$value];
        }
        if (! is_array($value)) {
            return [];
        }

        $values = [];
        foreach ($value as $item) {
            if ((is_string($item) || is_numeric($item)) && in_array((string) $item, $allowed, true)) {
                $values[] = (string) $item;
            }
        }

        return array_values(array_unique($values));
    }

    /** Return an integer id only when it belongs to a real row. */
    private function existingId($value, array $ids): ?int
    {
        if (! is_scalar($value) || ! is_numeric($value)) {
            return null;
        }
        $id = (int) $value;

        return in_array($id, array_map('intval', $ids), true) ? $id : null;
    }

    /** Clean query-string shape used by pagination and discovery visibility. */
    private function filterQuery(array $filters): array
    {
        $query = [];
        if ($filters['q'] !== '') {
            $query['q'] = $filters['q'];
        }
        if ($filters['categories'] !== []) {
            $query['category'] = $filters['categories'];
        }
        if ($filters['topics'] !== []) {
            $query['topic'] = $filters['topics'];
        }
        if ($filters['district_id']) {
            $query['district'] = $filters['district_id'];
        }
        if ($filters['division_id']) {
            $query['division'] = $filters['division_id'];
        }
        if ($filters['fee_type']) {
            $query['fee_type'] = $filters['fee_type'];
        }
        if ($filters['online']) {
            $query['online'] = 1;
        }
        if ($filters['date']) {
            $query['date'] = $filters['date'];
        }

        return $query;
    }

    /** FAQ copy mirrors the real verification, fee and booking flow. */
    private function directoryFaqs(): array
    {
        return [
            [
                'question' => 'কীভাবে উপযুক্ত বক্তা খুঁজব?',
                'answer' => 'নাম দিয়ে খুঁজুন, অথবা ক্যাটাগরি, বিষয়, জেলা, ফির ধরন ও অনুষ্ঠানের তারিখ ধরে ছাঁকুন। তারিখ দিলে ওই দিনে ফাঁকা বক্তাদেরই দেখানো হয়। প্রোফাইলে যোগ্যতা, ডেমো, ফির ধরন ও আগামী ২৪ মাসের ক্যালেন্ডার দেখে সিদ্ধান্ত নিন।',
            ],
            [
                'question' => '“যাচাইকৃত” ব্যাজ মানে কী?',
                'answer' => 'চারটি ধাপ পার হলে ব্যাজ দেওয়া হয়: আবেদন ও নথি, ভিডিও কলে পরিচয় মেলানো, প্রতিষ্ঠান বা রেফারেন্স থেকে নিশ্চিত হওয়া এবং অফিসিয়াল ফেসবুক/ইউটিউব পেজ মেলানো। ব্যাজ পরিচয় ও যোগ্যতার যাচাই বোঝায়; বক্তার বক্তব্য বা মতামত যাচাইয়ের দাবি করা হয় না।',
            ],
            [
                'question' => 'বক্তার ফি কীভাবে নির্ধারণ হয়?',
                'answer' => 'প্রোফাইলে ফির ধরন লেখা থাকে — ফ্রি, নির্ধারিত ফি বা আলোচনাসাপেক্ষ। চূড়ান্ত পরিমাণ ও শর্ত বুকিং নিশ্চিত হওয়ার আগে বক্তা বা তাঁর সহকারীর সঙ্গে পরিষ্কার করে নিন। কোনো টাকা পাঠানোর আগে যাচাইকৃত প্রোফাইল ও বুকিংয়ের তারিখ মিলিয়ে নেওয়া জরুরি।',
            ],
            [
                'question' => 'বুকিং কীভাবে কাজ করে?',
                'answer' => 'প্রোফাইলের ক্যালেন্ডারে ফাঁকা দিন বেছে অনুরোধ পাঠান। অনুরোধের পর তারিখটি ৭২ ঘণ্টা ধরে রাখা হয়; এর মধ্যে সাড়া না পেলে তারিখ ছেড়ে দেওয়া হয়। বুকিং নিশ্চিত হলে দুই পক্ষ রিমাইন্ডার পান। প্রকাশ্য ক্যালেন্ডারে বুকড দিনে শুধু জেলা দেখানো হয়, আয়োজকের নাম নয়।',
            ],
        ];
    }

    /** Parse a user-supplied date/month; invalid input means "ignore". */
    private function parseDate($value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }
        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}

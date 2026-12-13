<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Division;
use App\Models\Review;
use App\Models\Speaker;
use App\Support\DirectoryRanking;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class SpeakerController extends Controller
{
    public function index(Request $request)
    {
        $districts = District::orderBy('name')->get();
        $divisions = Division::orderBy('name')->get();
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
        // "Who is free on this date" — exclude speakers taken that
        // day. A pending slot does not exclude a multi-event speaker
        // (they can still take another event); booked/blocked does.
        if ($date) {
            $query->whereDoesntHave('slots', function ($q) use ($date) {
                $q->whereDate('date', $date->toDateString())
                    ->where(function ($q) {
                        $q->whereIn('status', ['booked', 'blocked'])
                            ->orWhere(function ($q) {
                                $q->where('status', 'pending')
                                    ->whereHas('speaker', fn ($s) => $s->where('allow_multiple_per_day', false));
                            });
                    });
            });
        }

        // Fair requirements-based ranking (see DirectoryRanking):
        // nobody is pinned at the top — completeness, recent
        // activity, genuine engagement and availability decide, and
        // equals rotate daily. Premium buys no main-list points; its
        // paid placement is the labelled premium strip below.
        // The matching set is scored in PHP (profile completeness
        // reuses the exact dashboard logic), then paginated manually;
        // the order is stable within a day across pages.
        $ranked = DirectoryRanking::sort($query->get());
        $speakers = $this->paginateRanked($ranked, $request, $filterQuery);

        // Premium strip: guaranteed labelled placement at the top of
        // the directory for the whole paid period, gated only by the
        // basic quality gate (published + verified + photo/bio/
        // topics/fee filled). Order inside the strip rotates daily.
        $premiumSpeakers = DirectoryRanking::sortPremiumStrip(
            $ranked->filter(fn (Speaker $speaker) => DirectoryRanking::premiumStripEligible($speaker))
        )->take(4);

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

        $statsRow = Speaker::published()->verified()
            ->selectRaw('count(*) as total, count(distinct district_id) as districts, count(distinct category) as categories')
            ->first();
        $stats = [
            'total' => (int) ($statsRow->total ?? 0),
            'districts' => (int) ($statsRow->districts ?? 0),
            'categories' => (int) ($statsRow->categories ?? 0),
        ];

        // Popular / recent / reviews use genuine records only and
        // exclude sample profiles. With samples alone these stay
        // empty, so the Blade sections are not rendered at all.
        $popularSpeakers = $this->directorySpeakerQuery()
            ->where('is_sample', false)
            ->where(function (Builder $q) {
                $q->where('views_count', '>', 0)
                    ->orWhereHas('bookings', fn (Builder $bookingQuery) => $bookingQuery->whereIn('status', ['confirmed', 'completed']));
            })
            ->orderByDesc('confirmed_bookings_count')
            ->orderByDesc('views_count')
            ->orderBy('name')
            ->take(4)
            ->get();

        $recentSpeakers = $this->directorySpeakerQuery()
            ->where('is_sample', false)
            ->latest('created_at')
            ->latest('id')
            ->take(4)
            ->get();

        $directoryReviews = Review::approved()
            // Review->speaker is withTrashed (history stays readable),
            // so exclude soft-deleted speakers explicitly here.
            ->whereHas('speaker', fn (Builder $q) => $q->published()->verified()->where('is_sample', false)->whereNull('speakers.deleted_at'))
            ->with(['speaker.district', 'speaker.division', 'organiser'])
            ->latest()
            ->take(6)
            ->get();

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
            // Discovery rails belong to the unfiltered first page;
            // filtered results should contain only matching speakers.
            'showDiscoverySections' => $filterQuery === [] && $speakers->currentPage() === 1,
            'faqs' => $this->directoryFaqs(),
            // Backwards-compatible name for any older partials.
            'category' => $selectedCategories[0] ?? null,
        ]);
    }

    public function show(Speaker $speaker, Request $request)
    {
        abort_unless($speaker->status === 'published' && $speaker->verified, 404);
        $speaker->increment('views_count');

        // Calendar month to show (within the 24-month window).
        $month = ($this->parseDate($request->input('month')) ?? today())->startOfMonth();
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
        $reviews = $speaker->approvedReviews()->with('organiser')->latest()->take(10)->get();
        $publishedQuestions = $speaker->publishedQuestions()->with('asker')->latest()->take(10)->get();

        return view('speakers.show', compact('speaker', 'month', 'slots', 'reviews', 'publishedQuestions'));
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
        $query = DirectoryRanking::withRankingData(
            Speaker::published()->verified()->with(['district', 'division'])
        )
            ->when($category, fn ($q) => $q->where('category', $category))
            ->whereDoesntHave('slots', function ($q) use ($date) {
                $q->whereDate('date', $date->toDateString())
                    ->where(function ($q) {
                        $q->whereIn('status', ['booked', 'blocked'])
                            ->orWhere(function ($q) {
                                $q->where('status', 'pending')
                                    ->whereHas('speaker', fn ($s) => $s->where('allow_multiple_per_day', false));
                            });
                    });
            });

        // Same fair ranking as the directory: requirements decide,
        // equals rotate daily, premium buys no position here.
        $speakers = $this->paginateRanked(
            DirectoryRanking::sort($query->get()),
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
     * Paginate an already-ranked collection (12 per page), preserving
     * the active filters in the page links.
     */
    private function paginateRanked($ranked, Request $request, array $filterQuery): LengthAwarePaginator
    {
        $page = max(1, (int) $request->input('page', 1));

        return (new LengthAwarePaginator(
            $ranked->forPage($page, 12)->values(),
            $ranked->count(),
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

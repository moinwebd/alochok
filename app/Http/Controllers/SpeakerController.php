<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Division;
use App\Models\Speaker;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SpeakerController extends Controller
{
    public function index(Request $request)
    {
        $query = Speaker::published()->verified()->with(['district', 'division']);

        $category = $request->input('category');
        if (is_string($category) && isset(Speaker::CATEGORIES[$category])) {
            $query->where('category', $category);
        } else {
            $category = null;
        }
        // Only scalar filter values are honoured; array input is ignored.
        if (is_string($request->input('q')) && $request->filled('q')) {
            $query->search($request->input('q'));
        }
        if (is_string($request->input('topic')) && $request->filled('topic')) {
            $query->whereJsonContains('topics', $request->input('topic'));
        }
        if (is_scalar($request->input('district')) && $request->filled('district')) {
            $query->where('district_id', $request->input('district'));
        }
        if (is_scalar($request->input('division')) && $request->filled('division')) {
            $query->where('division_id', $request->input('division'));
        }
        if (is_string($request->input('fee_type')) && $request->filled('fee_type')) {
            $query->where('fee_type', $request->input('fee_type'));
        }
        if ($request->filled('online')) {
            $query->where('online_available', true);
        }
        // "Who is free on this date" — exclude speakers taken that
        // day. A pending slot does not exclude a multi-event speaker
        // (they can still take another event); booked/blocked does.
        $date = $this->parseDate($request->input('date'));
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

        // Premium first, then by name — premium is a paid benefit.
        $speakers = $query->orderByRaw(
            '(select count(*) from premium_requests where premium_requests.speaker_id = speakers.id and premium_requests.status = ? and premium_requests.expires_at > ?) desc',
            ['approved', now()]
        )->orderBy('name')->paginate(12)->withQueryString();
        $districts = District::orderBy('name')->get();
        $divisions = Division::orderBy('name')->get();
        $categories = Speaker::CATEGORIES;
        $topics = Speaker::topicsForCategory($category ?? 'islamic');

        return view('speakers.index', compact('speakers', 'districts', 'divisions', 'categories', 'topics', 'category'));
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
        $speakers = Speaker::published()->verified()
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
            })
            ->orderByRaw(
                '(select count(*) from premium_requests where premium_requests.speaker_id = speakers.id and premium_requests.status = ? and premium_requests.expires_at > ?) desc',
                ['approved', now()]
            )
            ->orderBy('name')->paginate(12)->withQueryString();

        $categories = Speaker::CATEGORIES;

        return view('speakers.free-on-date', compact('speakers', 'date', 'categories', 'category'));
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

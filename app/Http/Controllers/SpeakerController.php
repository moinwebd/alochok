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
        if ($category && isset(Speaker::CATEGORIES[$category])) {
            $query->where('category', $category);
        } else {
            $category = null;
        }
        if ($request->filled('q')) {
            $query->search($request->input('q'));
        }
        if ($request->filled('topic')) {
            $query->whereJsonContains('topics', $request->input('topic'));
        }
        if ($request->filled('district')) {
            $query->where('district_id', $request->input('district'));
        }
        if ($request->filled('division')) {
            $query->where('division_id', $request->input('division'));
        }
        if ($request->filled('fee_type')) {
            $query->where('fee_type', $request->input('fee_type'));
        }
        if ($request->filled('online')) {
            $query->where('online_available', true);
        }
        // "Who is free on this date" — exclude speakers with a
        // pending/booked/blocked slot that day (unless multi-per-day).
        if ($request->filled('date')) {
            $date = Carbon::parse($request->input('date'))->toDateString();
            $query->whereDoesntHave('slots', function ($q) use ($date) {
                $q->whereDate('date', $date)->whereIn('status', ['pending', 'booked', 'blocked']);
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
        $month = $request->filled('month')
            ? Carbon::parse($request->input('month'))->startOfMonth()
            : today()->startOfMonth();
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
        $date = $request->filled('date') ? Carbon::parse($request->input('date')) : today();
        $category = $request->input('category');
        $speakers = Speaker::published()->verified()
            ->when($category && isset(Speaker::CATEGORIES[$category]), fn ($q) => $q->where('category', $category))
            ->whereDoesntHave('slots', function ($q) use ($date) {
                $q->whereDate('date', $date->toDateString())->whereIn('status', ['pending', 'booked', 'blocked']);
            })
            ->orderByRaw(
                '(select count(*) from premium_requests where premium_requests.speaker_id = speakers.id and premium_requests.status = ? and premium_requests.expires_at > ?) desc',
                ['approved', now()]
            )
            ->orderBy('name')->paginate(12)->withQueryString();

        return view('speakers.free-on-date', compact('speakers', 'date'));
    }
}

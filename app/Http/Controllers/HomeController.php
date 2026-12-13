<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\District;
use App\Models\Speaker;
use App\Support\DirectoryCache;
use App\Support\DirectoryRanking;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function home()
    {
        // Same fair ranking as the directory: requirements decide,
        // equals rotate daily — nobody is permanently featured.
        // Ranked IDs cached for five minutes (DirectoryCache, H8);
        // only the six featured speakers are loaded per request.
        $featured = DirectoryCache::hydrate(array_slice(
            DirectoryCache::rankedIds('home', [], fn () => DirectoryRanking::withRankingData(
                Speaker::published()->verified()->with(['district', 'division'])
            ))['ids'],
            0,
            6
        ));
        $topics = Speaker::TOPICS;
        $districts = DirectoryCache::remember('home-districts', fn () => District::orderBy('name')->get());
        $count = DirectoryCache::remember('home-count', fn () => Speaker::published()->verified()->count());
        $latestPosts = BlogPost::published()->with('category')->latest('published_at')->take(3)->get();

        return view('home', compact('featured', 'topics', 'districts', 'count', 'latestPosts'));
    }
}

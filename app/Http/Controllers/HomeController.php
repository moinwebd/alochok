<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\District;
use App\Models\Speaker;
use App\Support\DirectoryRanking;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function home()
    {
        // Same fair ranking as the directory: requirements decide,
        // equals rotate daily — nobody is permanently featured.
        $featured = DirectoryRanking::sort(
            DirectoryRanking::withRankingData(
                Speaker::published()->verified()->with(['district', 'division'])
            )->get()
        )->take(6);
        $topics = Speaker::TOPICS;
        $districts = District::orderBy('name')->get();
        $count = Speaker::published()->verified()->count();
        $latestPosts = BlogPost::published()->with('category')->latest('published_at')->take(3)->get();

        return view('home', compact('featured', 'topics', 'districts', 'count', 'latestPosts'));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\District;
use App\Models\Speaker;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function home()
    {
        $featured = Speaker::published()->verified()->orderByDesc('views_count')->take(6)->get();
        $topics = Speaker::TOPICS;
        $districts = District::orderBy('name')->get();
        $count = Speaker::published()->verified()->count();
        $latestPosts = BlogPost::published()->with('category')->latest('published_at')->take(3)->get();

        return view('home', compact('featured', 'topics', 'districts', 'count', 'latestPosts'));
    }
}

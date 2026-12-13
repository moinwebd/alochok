<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Speaker;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        // Sample speakers are demo data — never offer them to search engines.
        $speakers = Speaker::published()->verified()->where('is_sample', false)->select(['slug', 'updated_at'])->get();
        // Sample blog posts are demo data too — same rule as speakers.
        $posts = BlogPost::published()->where('is_sample', false)->select(['slug', 'updated_at'])->get();
        $xml = view('sitemap.index', compact('speakers', 'posts'))->render();

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }
}

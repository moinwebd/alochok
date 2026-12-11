<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Speaker;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $speakers = Speaker::published()->verified()->select(['slug', 'updated_at'])->get();
        $posts = BlogPost::published()->select(['slug', 'updated_at'])->get();
        $xml = view('sitemap.index', compact('speakers', 'posts'))->render();

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }
}

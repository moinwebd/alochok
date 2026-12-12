<?php

namespace App\Http\Controllers;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $query = BlogPost::published()->with(['category', 'author'])->latest('published_at');

        if (is_string($request->input('category')) && $request->filled('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $request->input('category')));
        }

        $posts = $query->paginate(10)->withQueryString();
        $categories = BlogCategory::orderBy('name')->get();

        return view('blog.index', compact('posts', 'categories'));
    }

    public function show(BlogPost $post)
    {
        abort_unless($post->isPublished(), 404);
        $post->increment('views_count');
        $related = BlogPost::published()
            ->where('id', '!=', $post->id)
            ->where('category_id', $post->category_id)
            ->latest('published_at')->take(3)->get();

        return view('blog.show', compact('post', 'related'));
    }
}

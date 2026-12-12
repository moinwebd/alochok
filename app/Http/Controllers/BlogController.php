<?php

namespace App\Http\Controllers;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $search = is_string($request->input('q')) ? trim($request->input('q')) : '';
        $categorySlug = is_string($request->input('category')) && $request->filled('category')
            ? $request->input('category')
            : null;

        $query = BlogPost::published()->with(['category', 'author'])->latest('published_at');

        if ($categorySlug) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where('title', 'like', $like)
                    ->orWhere('title_en', 'like', $like)
                    ->orWhere('excerpt', 'like', $like)
                    ->orWhere('excerpt_en', 'like', $like)
                    ->orWhere('body', 'like', $like);
            });
        }

        $posts = $query->paginate(9)->withQueryString();

        // Category nav shows only categories that actually have
        // published articles, with real counts — empty categories
        // (created for future editorial use) are never presented
        // as having content.
        $categories = BlogCategory::whereHas('posts', fn ($q) => $q->published())
            ->withCount(['posts as published_posts_count' => fn ($q) => $q->published()])
            ->orderBy('name')
            ->get();
        $activeCategory = $categorySlug
            ? $categories->firstWhere('slug', $categorySlug)
            : null;

        $isUnfilteredFirstPage = $search === '' && ! $categorySlug && $posts->currentPage() === 1;

        // Featured = the latest real (non-sample) published article,
        // labelled honestly as সর্বশেষ লেখা. There is no is_featured
        // flag and no invented popularity; with samples only, the
        // section is hidden entirely.
        $featuredPost = $isUnfilteredFirstPage
            ? BlogPost::published()->where('is_sample', false)
                ->with(['category', 'author'])->latest('published_at')->first()
            : null;

        // Popular = real views on real articles only.
        $popularPosts = BlogPost::published()->where('is_sample', false)
            ->where('views_count', '>', 0)
            ->with('category')
            ->orderByDesc('views_count')->latest('published_at')
            ->take(4)->get();

        $recentPosts = BlogPost::published()->with('category')
            ->latest('published_at')->take(4)->get();

        return view('blog.index', compact(
            'posts', 'categories', 'activeCategory', 'search',
            'featuredPost', 'popularPosts', 'recentPosts', 'isUnfilteredFirstPage'
        ));
    }

    public function show(BlogPost $post)
    {
        abort_unless($post->isPublished(), 404);
        $post->increment('views_count');
        $post->load(['category', 'author']);
        $related = BlogPost::published()
            ->where('id', '!=', $post->id)
            ->where('category_id', $post->category_id)
            ->with('category')
            ->latest('published_at')->take(3)->get();

        $blocks = $post->bodyBlocks();
        $headings = array_values(array_filter($blocks, fn ($block) => $block['type'] === 'heading'));

        return view('blog.show', compact('post', 'related', 'blocks', 'headings'));
    }
}

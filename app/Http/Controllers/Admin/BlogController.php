<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BlogController extends Controller
{
    public function index()
    {
        $posts = BlogPost::with(['category', 'author'])->latest('id')->paginate(15);
        $pendingQuestions = Question::whereIn('status', ['pending', 'answered'])
            ->with('speaker')->latest('id')->take(25)->get();
        $publishedQuestions = Question::where('status', 'published')
            ->with('speaker')->latest('id')->take(25)->get();
        $categories = BlogCategory::withCount('posts')->orderBy('name')->get();

        return view('admin.blog.index', compact('posts', 'pendingQuestions', 'publishedQuestions', 'categories'));
    }

    public function create()
    {
        return view('admin.blog.form', [
            'post' => new BlogPost(['status' => 'draft']),
            'categories' => BlogCategory::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validatePost($request);
        $data['author_id'] = $request->user()->id;
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? null, $data['title']);
        $data['published_at'] = ($data['status'] ?? 'draft') === 'published' ? now() : null;
        $post = BlogPost::create($data);
        ActivityLog::record($request->user(), 'blog.created', $post);

        return redirect()->route('admin.blog.index')->with('status', 'লেখা সংরক্ষিত হয়েছে।');
    }

    public function edit(BlogPost $post)
    {
        return view('admin.blog.form', [
            'post' => $post,
            'categories' => BlogCategory::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, BlogPost $post)
    {
        $data = $this->validatePost($request, $post);
        // Editing must never silently change the public URL: keep the
        // existing slug unless the admin explicitly sends a new one.
        $data['slug'] = ! empty($data['slug'])
            ? $this->uniqueSlug($data['slug'], $data['title'], $post->id)
            : $post->slug;
        $data['published_at'] = ($data['status'] ?? 'draft') === 'published'
            ? ($post->published_at ?? now()) : null;
        $post->update($data);
        ActivityLog::record($request->user(), 'blog.updated', $post);

        return redirect()->route('admin.blog.index')->with('status', 'লেখা হালনাগাদ হয়েছে।');
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'name_en' => 'nullable|string|max:255',
        ]);
        $slug = Str::slug($data['name_en'] ?? '') ?: Str::slug($data['name']) ?: 'category-'.Str::random(6);
        $base = $slug;
        $i = 2;
        while (BlogCategory::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }
        $category = BlogCategory::create($data + ['slug' => $slug]);
        ActivityLog::record($request->user(), 'blog.category_created', $category);

        return back()->with('status', 'ব্লগ ক্যাটাগরি তৈরি হয়েছে।');
    }

    public function destroy(Request $request, BlogPost $post)
    {
        if ($post->featured_image_path) {
            Storage::disk('public')->delete($post->featured_image_path);
        }
        $post->delete();
        ActivityLog::record($request->user(), 'blog.deleted', $post);

        return redirect()->route('admin.blog.index')->with('status', 'লেখা মুছে ফেলা হয়েছে।');
    }

    private function validatePost(Request $request, ?BlogPost $post = null): array
    {
        $data = $request->validate([
            'category_id' => 'nullable|exists:blog_categories,id',
            'title' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'slug' => 'nullable|string|max:255',
            'excerpt' => 'nullable|string|max:1000',
            'excerpt_en' => 'nullable|string|max:1000',
            'body' => 'required|string|max:50000',
            'body_en' => 'nullable|string|max:50000',
            'status' => 'required|in:draft,published',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            // Featured image: ≤200KB, same rule as speaker photos.
            'featured_image' => 'nullable|image|mimes:jpeg,png,webp|max:200',
        ]);

        if ($request->hasFile('featured_image')) {
            if ($post?->featured_image_path) {
                Storage::disk('public')->delete($post->featured_image_path);
            }
            $data['featured_image_path'] = $request->file('featured_image')
                ->store('blog', 'public');
        }
        unset($data['featured_image']);

        return $data;
    }

    private function uniqueSlug(?string $slug, string $title, ?int $ignoreId = null): string
    {
        $slug = $slug ? Str::slug($slug) : Str::slug($title);
        $slug = $slug ?: 'lekha-'.Str::random(6);
        $base = $slug;
        $i = 2;
        while (BlogPost::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }
        return $slug;
    }
}

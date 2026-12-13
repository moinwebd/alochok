<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Support\HtmlSanitizer;
use App\Support\ImageUpload;
use Illuminate\Support\Str;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $status = is_string($request->input('status')) && in_array($request->input('status'), ['draft', 'published'], true)
            ? $request->input('status') : null;
        $posts = BlogPost::with(['category', 'author'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('id')->paginate(15)->withQueryString();
        // Q&A queues paginate properly (no silent 25 cap) — each
        // queue has its own page parameter.
        $pendingQuestions = Question::whereIn('status', ['pending', 'answered'])
            ->with(['speaker', 'asker'])->latest('id')
            ->paginate(15, ['*'], 'qa_page')->withQueryString();
        $publishedQuestions = Question::where('status', 'published')
            ->with(['speaker', 'asker'])->latest('id')
            ->paginate(15, ['*'], 'published_page')->withQueryString();
        $categories = BlogCategory::withCount('posts')->orderBy('name')->get();

        return view('admin.blog.index', compact('posts', 'pendingQuestions', 'publishedQuestions', 'categories', 'status'));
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
        ]);
        $slug = Str::slug($data['name']) ?: 'category-'.Str::random(6);
        $base = $slug;
        $i = 2;
        while (BlogCategory::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }
        $category = BlogCategory::create($data + ['slug' => $slug]);
        ActivityLog::record($request->user(), 'blog.category_created', $category);

        return back()->with('status', 'ব্লগ ক্যাটাগরি তৈরি হয়েছে।');
    }

    public function updateCategory(Request $request, BlogCategory $category)
    {
        $data = $request->validate(['name' => 'required|string|max:255']);
        // Renaming keeps the slug (public URLs must not break).
        $category->update(['name' => $data['name']]);
        ActivityLog::record($request->user(), 'blog.category_updated', $category);

        return back()->with('status', 'ব্লগ ক্যাটাগরির নাম হালনাগাদ হয়েছে।');
    }

    public function destroyCategory(Request $request, BlogCategory $category)
    {
        if ($category->posts()->exists()) {
            return back()->withErrors(['category' =>
                'এই ক্যাটাগরিতে লেখা আছে — আগে লেখাগুলো অন্য ক্যাটাগরিতে সরান, তারপর মুছুন।']);
        }
        ActivityLog::record($request->user(), 'blog.category_deleted', $category, [
            'name' => $category->name,
        ]);
        $category->delete();

        return back()->with('status', 'ব্লগ ক্যাটাগরি মুছে ফেলা হয়েছে।');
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
            'slug' => 'nullable|string|max:255',
            'excerpt' => 'nullable|string|max:1000',
            'body' => 'required|string|max:50000',
            'status' => 'required|in:draft,published',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            // Featured image: accepted up to 10MB, stored compressed
            // under 200KB — same rule as speaker photos.
            'featured_image' => 'nullable|image|mimes:jpeg,png,webp|max:10240',
        ], [
            'featured_image.image' => 'ফিচার ছবি হিসেবে একটি ছবি দিন (JPEG, PNG বা WebP)।',
            'featured_image.mimes' => 'ফিচার ছবি JPEG, PNG বা WebP হতে হবে।',
            'featured_image.max' => 'ফিচার ছবি সর্বোচ্চ ১০MB হতে পারে।',
        ]);

        if ($request->hasFile('featured_image')) {
            if ($post?->featured_image_path) {
                Storage::disk('public')->delete($post->featured_image_path);
            }
            $data['featured_image_path'] = ImageUpload::storeUnder200Kb(
                $request->file('featured_image'), 'blog', 'featured_image', 1200);
        }
        unset($data['featured_image']);

        // Editor HTML is stored sanitized; legacy plain text typed
        // without the editor stays exactly as written.
        if (HtmlSanitizer::looksLikeHtml($data['body'])) {
            $data['body'] = HtmlSanitizer::clean($data['body']);
        }

        return $data;
    }

    private function uniqueSlug(?string $slug, string $title, ?int $ignoreId = null): string
    {
        return \App\Support\Slugger::unique(BlogPost::class, $slug ?: $title, 'lekha', $ignoreId);
    }
}

@extends('layouts.dashboard')

@section('title', ($post->exists ? 'লেখা সম্পাদনা' : 'নতুন লেখা').' — অ্যাডমিন')
@section('page_title', 'ব্লগ')
@section('dashboard_area', 'admin')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">{{ $post->exists ? 'লেখা সম্পাদনা' : 'নতুন লেখা' }}</h1>
<form method="POST" action="{{ $post->exists ? route('admin.blog.update', $post) : route('admin.blog.store') }}" enctype="multipart/form-data" class="mt-5 max-w-3xl space-y-4 rounded-lg border border-line bg-white p-6">
    @csrf
    <div>
        <label for="title" class="text-sm font-semibold">শিরোনাম *</label>
        <input id="title" type="text" name="title" required value="{{ old('title', $post->title) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
    </div>
    <div>
        <label for="title_en" class="text-sm font-semibold">শিরোনাম (English)</label>
        <input id="title_en" type="text" name="title_en" value="{{ old('title_en', $post->title_en) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
    </div>
    <div>
        <label for="slug" class="text-sm font-semibold">স্লাগ (URL)</label>
        <input id="slug" type="text" name="slug" value="{{ old('slug', $post->slug) }}" placeholder="খালি রাখলে শিরোনাম থেকে তৈরি হবে; সম্পাদনায় খালি রাখলে আগেরটাই থাকবে" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        @if($post->exists)<p class="mt-1 text-xs text-stone-500">স্লাগ বদলালে পুরোনো লিংক ভেঙে যাবে — দরকার না হলে বদলাবেন না।</p>@endif
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="category_id" class="text-sm font-semibold">বিভাগ</label>
            <select id="category_id" name="category_id" class="mt-1 w-full rounded-md border border-line px-3 py-2">
                <option value="">বেছে নিন</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id', $post->category_id) == $category->id)>{{ $category->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status" class="text-sm font-semibold">অবস্থা *</label>
            <select id="status" name="status" class="mt-1 w-full rounded-md border border-line px-3 py-2">
                <option value="draft" @selected(old('status', $post->status) === 'draft')>খসড়া (প্রকাশিত নয়)</option>
                <option value="published" @selected(old('status', $post->status) === 'published')>প্রকাশিত</option>
            </select>
        </div>
    </div>
    <div>
        <label for="excerpt" class="text-sm font-semibold">সারাংশ</label>
        <textarea id="excerpt" name="excerpt" rows="2" class="mt-1 w-full rounded-md border border-line px-3 py-2">{{ old('excerpt', $post->excerpt) }}</textarea>
    </div>
    <div>
        <label for="excerpt_en" class="text-sm font-semibold">সারাংশ (English)</label>
        <textarea id="excerpt_en" name="excerpt_en" rows="2" class="mt-1 w-full rounded-md border border-line px-3 py-2">{{ old('excerpt_en', $post->excerpt_en) }}</textarea>
    </div>
    <div>
        <label for="body" class="text-sm font-semibold">লেখা *</label>
        <textarea id="body" name="body" rows="12" required class="mt-1 w-full rounded-md border border-line px-3 py-2">{{ old('body', $post->body) }}</textarea>
        <p class="mt-1 text-xs text-stone-500">বানানো সাক্ষাৎকার, উদ্ধৃতি বা ঘটনা লিখবেন না — শুধু যাচাই করা সাধারণ তথ্য ও গাইড।</p>
    </div>
    <div>
        <label for="body_en" class="text-sm font-semibold">লেখা (English)</label>
        <textarea id="body_en" name="body_en" rows="8" class="mt-1 w-full rounded-md border border-line px-3 py-2">{{ old('body_en', $post->body_en) }}</textarea>
    </div>
    <div>
        <label for="featured_image" class="text-sm font-semibold">ফিচার ছবি (≤200KB, JPEG/PNG/WebP)</label>
        <input id="featured_image" type="file" name="featured_image" accept="image/jpeg,image/png,image/webp" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        @if($post->featured_image_path)<p class="mt-1 text-xs text-stone-500">বর্তমান: {{ $post->featured_image_path }}</p>@endif
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="meta_title" class="text-sm font-semibold">SEO শিরোনাম</label>
            <input id="meta_title" type="text" name="meta_title" value="{{ old('meta_title', $post->meta_title) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="meta_description" class="text-sm font-semibold">SEO বিবরণ</label>
            <input id="meta_description" type="text" name="meta_description" value="{{ old('meta_description', $post->meta_description) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
    </div>
    <button type="submit" class="btn-primary">সংরক্ষণ করুন</button>
</form>
@endsection

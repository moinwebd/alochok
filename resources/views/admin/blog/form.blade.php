@extends('layouts.dashboard')

@section('title', ($post->exists ? 'লেখা সম্পাদনা' : 'নতুন লেখা').' — অ্যাডমিন')
@section('page_title', 'ব্লগ')
@section('dashboard_area', 'admin')
@section('content')
<x-admin.page-header :title="$post->exists ? 'লেখা সম্পাদনা' : 'নতুন লেখা'" :back-url="route('admin.blog.index')" back-label="ব্লগে ফিরুন" />

<form method="POST" action="{{ $post->exists ? route('admin.blog.update', $post) : route('admin.blog.store') }}" enctype="multipart/form-data" class="mt-6 max-w-3xl space-y-6">
    @csrf

    <section class="admin-section space-y-4">
        <h2 class="admin-panel-title">লেখার তথ্য</h2>
        <div>
            <label for="title" class="admin-label">শিরোনাম *</label>
            <input id="title" type="text" name="title" required value="{{ old('title', $post->title) }}" class="admin-input">
        </div>
        <div>
            <label for="title_en" class="admin-label">শিরোনাম (English)</label>
            <input id="title_en" type="text" name="title_en" value="{{ old('title_en', $post->title_en) }}" class="admin-input">
        </div>
        <div>
            <label for="slug" class="admin-label">স্লাগ (URL)</label>
            <input id="slug" type="text" name="slug" value="{{ old('slug', $post->slug) }}" placeholder="খালি রাখলে শিরোনাম থেকে তৈরি হবে; সম্পাদনায় খালি রাখলে আগেরটাই থাকবে" class="admin-input">
            @if($post->exists)<p class="admin-help">স্লাগ বদলালে পুরোনো লিংক ভেঙে যাবে — দরকার না হলে বদলাবেন না।</p>@endif
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="category_id" class="admin-label">বিভাগ</label>
                <select id="category_id" name="category_id" class="admin-input">
                    <option value="">বেছে নিন</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $post->category_id) == $category->id)>{{ $category->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status" class="admin-label">অবস্থা *</label>
                <select id="status" name="status" class="admin-input">
                    <option value="draft" @selected(old('status', $post->status) === 'draft')>খসড়া (প্রকাশিত নয়)</option>
                    <option value="published" @selected(old('status', $post->status) === 'published')>প্রকাশিত</option>
                </select>
            </div>
        </div>
    </section>

    <section class="admin-section space-y-4">
        <h2 class="admin-panel-title">সারাংশ ও মূল লেখা</h2>
        <div>
            <label for="excerpt" class="admin-label">সারাংশ</label>
            <textarea id="excerpt" name="excerpt" rows="2" class="admin-input">{{ old('excerpt', $post->excerpt) }}</textarea>
        </div>
        <div>
            <label for="excerpt_en" class="admin-label">সারাংশ (English)</label>
            <textarea id="excerpt_en" name="excerpt_en" rows="2" class="admin-input">{{ old('excerpt_en', $post->excerpt_en) }}</textarea>
        </div>
        <div>
            <label for="body" class="admin-label">লেখা *</label>
            <textarea id="body" name="body" rows="12" required class="admin-input">{{ old('body', $post->body) }}</textarea>
            <p class="admin-help">বানানো সাক্ষাৎকার, উদ্ধৃতি বা ঘটনা লিখবেন না — শুধু যাচাই করা সাধারণ তথ্য ও গাইড।</p>
        </div>
        <div>
            <label for="body_en" class="admin-label">লেখা (English)</label>
            <textarea id="body_en" name="body_en" rows="8" class="admin-input">{{ old('body_en', $post->body_en) }}</textarea>
        </div>
    </section>

    <section class="admin-section space-y-4">
        <h2 class="admin-panel-title">ছবি ও SEO</h2>
        <div>
            <label for="featured_image" class="admin-label">ফিচার ছবি (JPEG/PNG/WebP, বড় ছবি নিজে থেকেই ছোট হবে)</label>
            <input id="featured_image" type="file" name="featured_image" accept="image/jpeg,image/png,image/webp" class="admin-input">
            @if($post->featured_image_path)<p class="admin-help">বর্তমান: {{ $post->featured_image_path }}</p>@endif
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="meta_title" class="admin-label">SEO শিরোনাম</label>
                <input id="meta_title" type="text" name="meta_title" value="{{ old('meta_title', $post->meta_title) }}" class="admin-input">
            </div>
            <div>
                <label for="meta_description" class="admin-label">SEO বিবরণ</label>
                <input id="meta_description" type="text" name="meta_description" value="{{ old('meta_description', $post->meta_description) }}" class="admin-input">
            </div>
        </div>
    </section>

    <div class="admin-section flex flex-wrap items-center gap-3">
        <button type="submit" class="btn-primary w-full sm:w-auto">সংরক্ষণ করুন</button>
    </div>
</form>
@endsection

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
            <label for="body" class="admin-label">লেখা *</label>
            @php
                $oldBody = old('body');
                $editorHtml = $oldBody !== null
                    ? (\App\Support\HtmlSanitizer::looksLikeHtml($oldBody)
                        ? \App\Support\HtmlSanitizer::clean($oldBody)
                        : '<p>'.nl2br(e($oldBody)).'</p>')
                    : $post->editorBody();
            @endphp
            <div class="blog-editor" data-blog-editor>
                <div class="blog-editor-toolbar" role="toolbar" aria-label="লেখা সাজানোর টুলবার" hidden data-editor-toolbar>
                    <button type="button" class="blog-editor-btn" data-editor-block="h2" title="বড় শিরোনাম">শিরোনাম</button>
                    <button type="button" class="blog-editor-btn" data-editor-block="h3" title="ছোট শিরোনাম">উপশিরোনাম</button>
                    <button type="button" class="blog-editor-btn" data-editor-block="p" title="সাধারণ অনুচ্ছেদ">অনুচ্ছেদ</button>
                    <span class="blog-editor-sep" aria-hidden="true"></span>
                    <button type="button" class="blog-editor-btn font-bold" data-editor-cmd="bold" title="মোটা হরফ">B</button>
                    <button type="button" class="blog-editor-btn italic" data-editor-cmd="italic" title="বাঁকা হরফ">I</button>
                    <button type="button" class="blog-editor-btn underline" data-editor-cmd="underline" title="নিচে দাগ">U</button>
                    <span class="blog-editor-sep" aria-hidden="true"></span>
                    <button type="button" class="blog-editor-btn" data-editor-cmd="insertUnorderedList" title="বুলেট তালিকা">• তালিকা</button>
                    <button type="button" class="blog-editor-btn" data-editor-cmd="insertOrderedList" title="সংখ্যার তালিকা">১. তালিকা</button>
                    <button type="button" class="blog-editor-btn" data-editor-block="blockquote" title="উদ্ধৃতি">উদ্ধৃতি</button>
                    <span class="blog-editor-sep" aria-hidden="true"></span>
                    <button type="button" class="blog-editor-btn" data-editor-link title="লিংক যোগ করুন">লিংক</button>
                    <button type="button" class="blog-editor-btn" data-editor-cmd="unlink" title="লিংক সরান">লিংক সরান</button>
                    <button type="button" class="blog-editor-btn" data-editor-cmd="removeFormat" title="সাজানো মুছুন">সাজানো মুছুন</button>
                </div>
                <div class="blog-editor-surface article-body" contenteditable="true" role="textbox" aria-multiline="true" aria-label="লেখা" hidden data-editor-surface>{!! $editorHtml !!}</div>
                <textarea id="body" name="body" rows="12" required class="admin-input" data-editor-textarea>{{ $editorHtml }}</textarea>
                <p class="admin-help flex flex-wrap justify-between gap-2">
                    <span>বানানো সাক্ষাৎকার, উদ্ধৃতি বা ঘটনা লিখবেন না — শুধু যাচাই করা সাধারণ তথ্য ও গাইড।</span>
                    <span data-editor-count hidden></span>
                </p>
            </div>
            <script>
            (function () {
                var root = document.querySelector('[data-blog-editor]');
                if (!root) return;
                var surface = root.querySelector('[data-editor-surface]');
                var textarea = root.querySelector('[data-editor-textarea]');
                var toolbar = root.querySelector('[data-editor-toolbar]');
                var count = root.querySelector('[data-editor-count]');
                var bn = function (n) { return String(n).replace(/[0-9]/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }); };
                var sync = function () {
                    textarea.value = surface.innerHTML.trim();
                    var words = surface.innerText.trim().split(/\s+/).filter(Boolean).length;
                    count.textContent = bn(words) + ' শব্দ';
                };
                surface.hidden = false;
                toolbar.hidden = false;
                count.hidden = false;
                textarea.hidden = true;
                textarea.removeAttribute('required');
                if (!surface.innerHTML.trim()) surface.innerHTML = '<p><br></p>';
                sync();
                surface.addEventListener('input', sync);
                root.closest('form').addEventListener('submit', sync);
                toolbar.addEventListener('mousedown', function (e) { e.preventDefault(); });
                toolbar.addEventListener('click', function (e) {
                    var btn = e.target.closest('button');
                    if (!btn) return;
                    surface.focus();
                    if (btn.dataset.editorBlock) {
                        document.execCommand('formatBlock', false, btn.dataset.editorBlock);
                    } else if (btn.hasAttribute('data-editor-link')) {
                        var url = window.prompt('লিংকের ঠিকানা দিন (https://…)');
                        if (url) document.execCommand('createLink', false, url.trim());
                    } else if (btn.dataset.editorCmd) {
                        document.execCommand(btn.dataset.editorCmd, false, null);
                    }
                    sync();
                });
                surface.addEventListener('paste', function (e) {
                    e.preventDefault();
                    var text = (e.clipboardData || window.clipboardData).getData('text/plain');
                    var html = text.split(/\n{2,}/).map(function (para) {
                        var div = document.createElement('div');
                        div.textContent = para.trim();
                        return '<p>' + div.innerHTML.replace(/\n/g, '<br>') + '</p>';
                    }).join('');
                    document.execCommand('insertHTML', false, html);
                    sync();
                });
            })();
            </script>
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

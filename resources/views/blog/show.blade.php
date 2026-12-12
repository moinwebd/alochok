@extends('layouts.app')

@section('title', $post->metaTitle().' | আলোচক ব্লগ')
@section('meta_description', $post->metaDescription())
@section('canonical', route('blog.show', $post->slug))
@section('og_type', 'article')
@push('head')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'BlogPosting',
    'headline' => $post->title,
    'description' => $post->metaDescription(),
    'datePublished' => $post->published_at?->toIso8601String(),
    'author' => ['@type' => 'Organization', 'name' => 'Alochok'],
    'mainEntityOfPage' => route('blog.show', $post->slug),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>
@endpush
@section('content')
<article class="mx-auto max-w-3xl">
    {{-- Breadcrumb --}}
    <nav aria-label="ব্রেডক্রাম্ব" class="flex flex-wrap items-center gap-1.5 text-sm text-stone-500">
        <a href="{{ route('home') }}" class="font-semibold transition hover:text-emerald-800">হোম</a>
        <span aria-hidden="true">›</span>
        <a href="{{ route('blog.index') }}" class="font-semibold transition hover:text-emerald-800">ব্লগ</a>
        @if($post->category)
            <span aria-hidden="true">›</span>
            <a href="{{ route('blog.index', ['category' => $post->category->slug]) }}" class="font-semibold transition hover:text-emerald-800">{{ $post->category->label() }}</a>
        @endif
    </nav>

    <header class="mt-6">
        <div class="flex flex-wrap items-center gap-2 text-sm text-stone-500">
            @if($post->category)<span class="badge-soft">{{ $post->category->label() }}</span>@endif
            @if($post->is_sample)<span class="badge-soft bg-amber-100 text-amber-900 ring-amber-300/60">নমুনা লেখা</span>@endif
            <span>{{ $post->published_at?->format('d M Y') }}</span>
            <span aria-hidden="true">·</span>
            <span>{{ $post->readingTimeLabel() }}</span>
            @if($post->author)
                <span aria-hidden="true">·</span>
                <span>{{ $post->author->name }}</span>
            @endif
        </div>
        <h1 class="mt-3 text-3xl font-bold leading-[1.3] text-emerald-950 sm:text-4xl sm:leading-[1.28]">{{ $post->displayTitle() }}</h1>
        @if($post->displayExcerpt())
            <p class="mt-4 text-lg leading-relaxed text-stone-600">{{ $post->displayExcerpt() }}</p>
        @endif
        @if($post->is_sample)
            <p class="mt-4 rounded-xl border border-amber-200 bg-amber-100 px-4 py-3 text-sm text-amber-900" role="note">
                এটি একটি <strong>নমুনা লেখা</strong> — এতে কোনো নির্দিষ্ট বক্তা, অনুষ্ঠান বা উদ্ধৃতি নেই।
            </p>
        @endif
    </header>

    @if($post->featured_image_path)
        <figure class="mt-7">
            <img src="{{ Storage::url($post->featured_image_path) }}" alt="{{ $post->displayTitle() }}" class="aspect-[16/9] w-full rounded-[18px] object-cover ring-1 ring-line">
        </figure>
    @endif

    {{-- Table of contents, only from real headings in the body --}}
    @if(count($headings) >= 2)
        <nav class="card-flat mt-8 p-5" aria-label="লেখার সূচি">
            <p class="text-base font-bold text-emerald-950">এই লেখায় যা আছে</p>
            <ol class="mt-3 space-y-1">
                @foreach($headings as $heading)
                    <li>
                        <a href="#{{ $heading['id'] }}" class="flex min-h-11 items-center gap-2.5 rounded-xl px-3 py-2 font-semibold text-stone-700 transition hover:bg-emerald-50 hover:text-emerald-900">
                            <span class="text-sm font-bold text-amber-600">{{ $loop->iteration }}</span>
                            {{ $heading['text'] }}
                        </a>
                    </li>
                @endforeach
            </ol>
        </nav>
    @endif

    <div class="article-body mt-8">
        @foreach($blocks as $block)
            @if($block['type'] === 'heading')
                <h2 id="{{ $block['id'] }}">{{ $block['text'] }}</h2>
            @else
                <p>{{ $block['text'] }}</p>
            @endif
        @endforeach
    </div>

    @include('partials.ad-slot', ['slot' => 'blog-post-bottom'])

    {{-- Share: real share URLs only --}}
    @php $shareUrl = route('blog.show', $post->slug); @endphp
    <div class="mt-10 flex flex-wrap items-center gap-2 border-t border-line pt-6">
        <span class="mr-1 font-bold text-emerald-950">শেয়ার করুন</span>
        <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($shareUrl) }}" target="_blank" rel="noopener noreferrer" class="btn-outline btn-sm">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.5 21v-7h2.4l.4-3h-2.8V9.1c0-.9.3-1.5 1.6-1.5h1.3V4.9c-.3 0-1.1-.1-2-.1-2 0-3.4 1.2-3.4 3.5V11H8.5v3H11v7h2.5Z"/></svg>
            ফেসবুক
        </a>
        <a href="https://wa.me/?text={{ urlencode($post->displayTitle().' — '.$shareUrl) }}" target="_blank" rel="noopener noreferrer" class="btn-outline btn-sm">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.5 8.5 0 0 1-12.4 7.5L3 21l2-5.4A8.5 8.5 0 1 1 21 11.5Z"/></svg>
            হোয়াটসঅ্যাপ
        </a>
        <button type="button" class="btn-outline btn-sm" data-copy-link="{{ $shareUrl }}">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 14a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 10a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/></svg>
            <span data-copy-label>লিংক কপি করুন</span>
        </button>
    </div>

    {{-- Next step CTA --}}
    <div class="about-motif mt-8 rounded-[18px] p-6 ring-1 ring-line sm:p-8">
        <h2 class="text-xl font-bold text-emerald-950">যাচাই করা বক্তা খুঁজছেন?</h2>
        <p class="mt-2 leading-relaxed text-stone-600">প্রতিটি প্রোফাইলে পরিচয় যাচাইয়ের বিবরণ আর ২৪ মাসের ক্যালেন্ডার দেখে নিশ্চিন্তে বুক করুন।</p>
        <div class="mt-5 flex flex-wrap gap-3">
            <a href="{{ route('speakers.index') }}" class="btn-primary px-6">বক্তাদের তালিকা দেখুন</a>
            <a href="{{ route('how_verification_works') }}" class="btn-outline px-6">যাচাই কীভাবে হয়</a>
        </div>
    </div>

    <p class="mt-8">
        <a href="{{ route('blog.index') }}" class="section-more">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="rotate-180"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            সব লেখায় ফিরুন
        </a>
    </p>
</article>

@if($related->isNotEmpty())
<section class="mx-auto mt-12 max-w-5xl" aria-label="সম্পর্কিত লেখা">
    <div class="section-head">
        <h2 class="section-title">সম্পর্কিত লেখা</h2>
        <a href="{{ route('blog.index') }}" class="section-more">
            সব লেখা
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>
    </div>
    <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($related as $item)
            @include('partials.blog-card', ['post' => $item])
        @endforeach
    </div>
</section>
@endif
@endsection

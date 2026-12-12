@extends('layouts.app')

@section('title', 'ব্লগ | আলোচক')
@section('meta_description', 'মাহফিলের বক্তা বুক করার গাইড, যাচাইকৃত বক্তা চেনার উপায় আর প্রকাশিত প্রশ্নোত্তর — আলোচক ব্লগ।')
@section('canonical', route('blog.index'))
@section('content')
{{-- Hero — Alochok Journal --}}
<section class="pb-8 pt-6 sm:pt-10">
    <div class="grid items-center gap-10 lg:grid-cols-12">
        <div class="lg:col-span-7">
            <p class="eyebrow"><span class="font-english tracking-[0.18em]">Alochok Journal</span></p>
            <h1 class="mt-4 max-w-2xl text-4xl font-bold leading-[1.25] text-emerald-950 sm:text-5xl sm:leading-[1.22]">জানুন, বুঝুন, <span class="underline decoration-amber-400 decoration-[0.09em] underline-offset-[0.22em]">সঠিক সিদ্ধান্ত</span> নিন।</h1>
            <p class="mt-5 max-w-xl text-lg leading-relaxed text-stone-600">
                বক্তা খোঁজা, পরিচয় যাচাই, বুকিং এবং অনুষ্ঠান আয়োজন সম্পর্কে প্রয়োজনীয় গাইড ও তথ্য।
            </p>
            <form method="GET" action="{{ route('blog.index') }}" class="search-card mt-7 max-w-2xl" role="search">
                @if($activeCategory)<input type="hidden" name="category" value="{{ $activeCategory->slug }}">@endif
                <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
                    <div class="min-w-0 flex-1">
                        <label class="mb-1 block px-1 text-xs font-bold tracking-wide text-stone-500" for="blog-q">লেখা খুঁজুন</label>
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                            <input id="blog-q" type="search" name="q" value="{{ $search }}" placeholder="শিরোনাম বা কীওয়ার্ড লিখুন" class="search-field pl-11">
                        </div>
                    </div>
                    <button type="submit" class="btn-primary min-h-12 px-6">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                        খুঁজুন
                    </button>
                </div>
            </form>
            <p class="mt-4 text-sm text-stone-500">গাইড আর বক্তাদের প্রকাশিত প্রশ্নোত্তর — কোনো লেখায় বানানো সাক্ষাৎকার বা উদ্ধৃতি নেই।</p>
        </div>
        <div class="hidden lg:col-span-5 lg:block">
            <div class="about-motif rounded-[18px] p-6 ring-1 ring-line sm:p-8" data-reveal aria-hidden="true">
                <span class="verified-popover-icon h-14 w-14 rounded-2xl">
                    <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>
                </span>
                <p class="mt-5 text-xl font-bold leading-snug text-emerald-950">প্রতারণা এড়িয়ে আসল বক্তাকে চিনুন</p>
                <p class="mt-2 leading-relaxed text-stone-600">যাচাইয়ের ব্যাজের অর্থ, বুকিংয়ের ধাপ আর অনুষ্ঠান আয়োজনের প্রস্তুতি — সব গাইড এক জায়গায়।</p>
            </div>
        </div>
    </div>
</section>

{{-- Category navigation — real categories with published posts only --}}
@if($categories->isNotEmpty())
<nav class="flex flex-wrap gap-2 border-t border-line pt-6" aria-label="ব্লগের বিভাগ">
    <a href="{{ route('blog.index', array_filter(['q' => $search])) }}" @class(['blog-cat-link', 'blog-cat-link-active' => ! $activeCategory]) @if(! $activeCategory) aria-current="page" @endif>সব লেখা</a>
    @foreach($categories as $category)
        <a href="{{ route('blog.index', array_filter(['category' => $category->slug, 'q' => $search])) }}" @class(['blog-cat-link', 'blog-cat-link-active' => $activeCategory?->id === $category->id]) @if($activeCategory?->id === $category->id) aria-current="page" @endif>
            {{ $category->label() }}
            <span class="blog-cat-count">{{ $category->published_posts_count }}</span>
        </a>
    @endforeach
</nav>
@endif

@include('partials.ad-slot', ['slot' => 'blog-list-top'])

{{-- Featured: latest real article, honestly labelled. Hidden while
     only sample posts exist — no invented featured status. --}}
@if($featuredPost)
<section class="mt-8" aria-label="সর্বশেষ লেখা">
    <article class="blog-card card card-hover grid overflow-hidden md:grid-cols-2" data-reveal>
        <a href="{{ route('blog.show', $featuredPost->slug) }}" class="blog-thumb aspect-auto min-h-56 md:min-h-full" tabindex="-1" aria-hidden="true">
            @if($featuredPost->featured_image_path)
                <img src="{{ Storage::url($featuredPost->featured_image_path) }}" alt="">
            @else
                <span class="blog-thumb-placeholder">
                    <span class="blog-thumb-initial">{{ mb_substr($featuredPost->category?->label() ?? 'আ', 0, 1) }}</span>
                </span>
            @endif
        </a>
        <div class="flex flex-col p-6 sm:p-8">
            <div class="flex flex-wrap items-center gap-2 text-xs text-stone-500">
                <span class="badge-soft bg-emerald-100 text-emerald-900 ring-emerald-800/15">সর্বশেষ লেখা</span>
                @if($featuredPost->category)<span class="badge-soft">{{ $featuredPost->category->label() }}</span>@endif
                <span>{{ $featuredPost->published_at?->format('d M Y') }}</span>
                <span aria-hidden="true">·</span>
                <span>{{ $featuredPost->readingTimeLabel() }}</span>
            </div>
            <h2 class="mt-3 text-2xl font-bold leading-snug text-emerald-950 sm:text-3xl">
                <a href="{{ route('blog.show', $featuredPost->slug) }}" class="transition hover:text-emerald-700">{{ $featuredPost->displayTitle() }}</a>
            </h2>
            @if($featuredPost->displayExcerpt())
                <p class="mt-3 leading-relaxed text-stone-600">{{ $featuredPost->displayExcerpt() }}</p>
            @endif
            <div class="mt-auto pt-6">
                <a href="{{ route('blog.show', $featuredPost->slug) }}" class="btn-primary px-6">লেখাটি পড়ুন</a>
            </div>
        </div>
    </article>
</section>
@endif

<div class="mt-10 grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_300px]">
    <section aria-label="লেখার তালিকা">
        <div class="section-head">
            <h2 class="section-title">
                @if($search !== '')
                    “{{ $search }}” — খোঁজার ফলাফল
                @elseif($activeCategory)
                    {{ $activeCategory->label() }}
                @else
                    সব লেখা
                @endif
            </h2>
            @if($posts->total() > 0)
                <p class="text-sm text-stone-500">{{ $posts->total() }}টি লেখা</p>
            @endif
        </div>

        @if($posts->isNotEmpty())
            <div class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-3" data-blog-grid>
                @foreach($posts as $post)
                    @include('partials.blog-card', ['post' => $post])
                @endforeach
            </div>
            <div class="mt-8">{{ $posts->links() }}</div>
        @else
            <div class="card-flat mt-6 p-8 text-center">
                <p class="text-lg font-bold text-emerald-950">কোনো লেখা পাওয়া যায়নি</p>
                <p class="mx-auto mt-2 max-w-md leading-relaxed text-stone-600">
                    @if($search !== '')
                        “{{ $search }}” দিয়ে কোনো লেখা মেলেনি। অন্য শব্দ দিয়ে খুঁজুন, কিংবা সব লেখা দেখুন।
                    @else
                        এই বিভাগে এখনো কোনো লেখা প্রকাশিত হয়নি।
                    @endif
                </p>
                <a href="{{ route('blog.index') }}" class="btn-outline mt-5">সব লেখা দেখুন</a>
            </div>
        @endif

        {{-- Mobile: collapsible sidebar sections below the grid --}}
        <div class="mt-8 space-y-4 lg:hidden">
            @include('partials.blog-sidebar', ['collapsible' => true])
        </div>
    </section>

    <aside class="sticky top-24 hidden space-y-4 lg:block" aria-label="ব্লগ সাইডবার">
        @include('partials.blog-sidebar', ['collapsible' => false])
    </aside>
</div>
@endsection

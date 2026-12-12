{{-- Blog sidebar sections. Rendered twice by the index: static on
     large screens, collapsible <details> on mobile. Real data
     only — popular appears solely from genuine views. --}}
@php $collapsible = $collapsible ?? false; @endphp

@if($categories->isNotEmpty())
    @if($collapsible)<details class="card-flat p-5"><summary class="cursor-pointer text-base font-bold text-emerald-950">বিভাগসমূহ</summary>@else<section class="card-flat p-5" aria-label="বিভাগসমূহ"><h2 class="text-base font-bold text-emerald-950">বিভাগসমূহ</h2>@endif
    <ul class="mt-3 space-y-1">
        <li>
            <a href="{{ route('blog.index', array_filter(['q' => $search])) }}" @class(['flex min-h-11 items-center justify-between gap-2 rounded-xl px-3 py-2 font-semibold transition hover:bg-emerald-50', 'bg-emerald-100 text-emerald-950' => ! $activeCategory, 'text-stone-700' => $activeCategory])>
                সব লেখা
            </a>
        </li>
        @foreach($categories as $category)
            <li>
                <a href="{{ route('blog.index', array_filter(['category' => $category->slug, 'q' => $search])) }}" @class(['flex min-h-11 items-center justify-between gap-2 rounded-xl px-3 py-2 font-semibold transition hover:bg-emerald-50', 'bg-emerald-100 text-emerald-950' => $activeCategory?->id === $category->id, 'text-stone-700' => $activeCategory?->id !== $category->id]) @if($activeCategory?->id === $category->id) aria-current="page" @endif>
                    {{ $category->label() }}
                    <span class="blog-cat-count">{{ $category->published_posts_count }}</span>
                </a>
            </li>
        @endforeach
    </ul>
    @if($collapsible)</details>@else</section>@endif
@endif

@if($popularPosts->isNotEmpty())
    @if($collapsible)<details class="card-flat p-5"><summary class="cursor-pointer text-base font-bold text-emerald-950">জনপ্রিয় লেখা</summary>@else<section class="card-flat p-5" aria-label="জনপ্রিয় লেখা"><h2 class="text-base font-bold text-emerald-950">জনপ্রিয় লেখা</h2>@endif
    <ol class="mt-3 space-y-3">
        @foreach($popularPosts as $popular)
            <li class="flex gap-3">
                <span class="text-xl font-bold leading-none text-amber-500" aria-hidden="true">{{ $loop->iteration }}</span>
                <div class="min-w-0">
                    <a href="{{ route('blog.show', $popular->slug) }}" class="font-semibold leading-snug text-emerald-950 transition hover:text-emerald-700">{{ $popular->displayTitle() }}</a>
                    <p class="mt-0.5 text-xs text-stone-500">{{ $popular->published_at?->format('d M Y') }} · {{ $popular->readingTimeLabel() }}</p>
                </div>
            </li>
        @endforeach
    </ol>
    @if($collapsible)</details>@else</section>@endif
@endif

@if($recentPosts->isNotEmpty())
    @if($collapsible)<details class="card-flat p-5"><summary class="cursor-pointer text-base font-bold text-emerald-950">সম্প্রতি প্রকাশিত</summary>@else<section class="card-flat p-5" aria-label="সম্প্রতি প্রকাশিত"><h2 class="text-base font-bold text-emerald-950">সম্প্রতি প্রকাশিত</h2>@endif
    <ul class="mt-3 space-y-3">
        @foreach($recentPosts as $recent)
            <li>
                <a href="{{ route('blog.show', $recent->slug) }}" class="font-semibold leading-snug text-emerald-950 transition hover:text-emerald-700">{{ $recent->displayTitle() }}</a>
                <p class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-stone-500">
                    @if($recent->category)<span>{{ $recent->category->label() }}</span><span aria-hidden="true">·</span>@endif
                    <span>{{ $recent->published_at?->format('d M Y') }}</span>
                    @if($recent->is_sample)<span class="badge-soft bg-amber-100 text-amber-900 ring-amber-300/60">নমুনা লেখা</span>@endif
                </p>
            </li>
        @endforeach
    </ul>
    @if($collapsible)</details>@else</section>@endif
@endif

@if($collapsible)<details class="about-motif rounded-[14px] p-5 ring-1 ring-line"><summary class="cursor-pointer text-base font-bold text-emerald-950">যাচাই গাইড</summary>@else<section class="about-motif rounded-[14px] p-5 ring-1 ring-line" aria-label="যাচাই গাইড"><h2 class="text-base font-bold text-emerald-950">যাচাই গাইড</h2>@endif
<ul class="mt-3 space-y-1 font-semibold">
    <li><a href="{{ route('how_verification_works') }}" class="flex min-h-11 items-center rounded-xl px-3 py-2 text-emerald-900 transition hover:bg-white/70">যাচাই কীভাবে হয়</a></li>
    <li><a href="{{ route('speakers.index') }}" class="flex min-h-11 items-center rounded-xl px-3 py-2 text-emerald-900 transition hover:bg-white/70">যাচাইকৃত বক্তাদের তালিকা</a></li>
    <li><a href="{{ route('speakers.free_on_date') }}" class="flex min-h-11 items-center rounded-xl px-3 py-2 text-emerald-900 transition hover:bg-white/70">এই দিনে কে ফাঁকা</a></li>
    <li><a href="{{ route('about') }}" class="flex min-h-11 items-center rounded-xl px-3 py-2 text-emerald-900 transition hover:bg-white/70">আলোচক সম্পর্কে</a></li>
</ul>
@if($collapsible)</details>@else</section>@endif

{{-- Blog article card. Real data only: category, date, reading
     time from body length; sample posts stay clearly marked.
     No featured image → branded lattice placeholder, never stock. --}}
<article class="blog-card card card-hover flex h-full flex-col overflow-hidden" data-reveal>
    <a href="{{ route('blog.show', $post->slug) }}" class="blog-thumb" tabindex="-1" aria-hidden="true">
        @if($post->featured_image_path)
            <img src="{{ Storage::url($post->featured_image_path) }}" alt="" loading="lazy">
        @else
            <span class="blog-thumb-placeholder">
                <span class="blog-thumb-initial">{{ mb_substr($post->category?->label() ?? 'আ', 0, 1) }}</span>
            </span>
        @endif
    </a>
    <div class="flex flex-1 flex-col p-5">
        <div class="flex flex-wrap items-center gap-2 text-xs text-stone-500">
            @if($post->category)<span class="badge-soft">{{ $post->category->label() }}</span>@endif
            @if($post->is_sample)<span class="badge-soft bg-amber-100 text-amber-900 ring-amber-300/60">নমুনা লেখা</span>@endif
            <span>{{ $post->published_at?->format('d M Y') }}</span>
            <span aria-hidden="true">·</span>
            <span>{{ $post->readingTimeLabel() }}</span>
        </div>
        <h3 class="mt-2.5 text-lg font-bold leading-snug text-emerald-950">
            <a href="{{ route('blog.show', $post->slug) }}" class="transition hover:text-emerald-700">{{ $post->displayTitle() }}</a>
        </h3>
        @if($post->displayExcerpt())
            <p class="mt-2 line-clamp-3 leading-relaxed text-stone-600">{{ $post->displayExcerpt() }}</p>
        @endif
        <a href="{{ route('blog.show', $post->slug) }}" class="section-more mt-auto pt-4">
            পুরো লেখা পড়ুন
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>
    </div>
</article>

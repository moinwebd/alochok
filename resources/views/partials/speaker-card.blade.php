<article class="speaker-card @if($speaker->isPremium()) speaker-card-premium @endif" data-reveal @isset($delay) data-reveal-delay="{{ $delay }}" @endisset>
    <div class="flex items-start gap-4">
        @if($speaker->photo_path)
            <span class="speaker-avatar">
                <img src="{{ Storage::url($speaker->photo_path) }}" alt="{{ $speaker->name }}" loading="lazy">
            </span>
        @else
            <span class="speaker-avatar" aria-hidden="true">{{ mb_substr($speaker->name, 0, 1) }}</span>
        @endif
        <div class="min-w-0">
            <h3 class="text-lg font-bold leading-snug text-emerald-950">
                <a href="{{ route('speakers.show', $speaker->slug) }}" class="transition hover:text-emerald-700">{{ $speaker->name }}</a>
            </h3>
            @if($speaker->designation)
                <p class="mt-0.5 text-[15px] font-medium leading-snug text-stone-700">{{ $speaker->designation }}</p>
            @endif
            <p class="mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-sm leading-snug text-stone-600">
                @if($speaker->institution)<span>{{ $speaker->institution }}</span>@endif
                @if($speaker->district)
                    <span class="inline-flex items-center gap-1">
                        <svg class="h-4 w-4 shrink-0 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s7-5.1 7-11a7 7 0 1 0-14 0c0 5.9 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                        {{ $speaker->district->label() }}
                    </span>
                @endif
            </p>
        </div>
    </div>

    <div class="mt-3.5 flex flex-wrap gap-1.5">
        @include('partials.verified-badge', ['speaker' => $speaker])
        @if($speaker->isPremium())<span class="badge-premium">প্রিমিয়াম</span>@endif
        <span class="badge-type">{{ $speaker->categoryLabel() }}</span>
        @foreach($speaker->topicLabels() as $topic)
            <span class="badge-soft">{{ $topic }}</span>
        @endforeach
    </div>

    @if($speaker->bio)
        <p class="mt-3 line-clamp-3 text-sm leading-relaxed text-stone-600">{{ $speaker->bio }}</p>
    @endif

    @isset($directoryMetric)
        @if($directoryMetric)
            <p class="mt-3 flex items-start gap-2 text-sm font-semibold leading-relaxed text-emerald-800">
                <svg class="mt-1 h-4 w-4 shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19V5M4 19h16M8 16v-5M12 16V8M16 16v-8"/></svg>
                <span>{{ $directoryMetric }}</span>
            </p>
        @endif
    @endisset

    <div class="min-h-4 flex-1" aria-hidden="true"></div>
    <div class="flex flex-wrap items-center gap-x-3 gap-y-2 border-t border-line pt-4 text-sm">
        <span class="text-stone-600">ফি: <strong class="font-bold text-emerald-950">{{ $speaker->feeLabel() }}</strong></span>
        @if($speaker->averageRating())
            <span class="text-stone-600">
                গড় রেটিং: <strong class="font-bold text-emerald-950">{{ $speaker->averageRating() }} / ৫</strong>
                @if(array_key_exists('approved_reviews_count', $speaker->getAttributes()))
                    <span class="text-stone-500">({{ $speaker->approved_reviews_count }}টি রিভিউ)</span>
                @endif
            </span>
        @endif
        <a href="{{ route('speakers.show', $speaker->slug) }}" class="btn-primary btn-sm ml-auto">প্রোফাইল দেখুন</a>
    </div>
</article>

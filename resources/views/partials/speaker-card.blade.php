<article class="speaker-card" data-reveal @isset($delay) data-reveal-delay="{{ $delay }}" @endisset>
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
            @if($speaker->designation)<p class="mt-0.5 text-[15px] font-medium leading-snug text-stone-600">{{ $speaker->designation }}</p>@endif
            <p class="text-sm leading-snug text-stone-500">
                {{ $speaker->categoryLabel() }}
                @if($speaker->institution) · {{ $speaker->institution }} @endif
                @if($speaker->district) · {{ $speaker->district->label() }} @endif
            </p>
        </div>
    </div>
    <div class="mt-3.5 flex flex-wrap gap-1.5">
        @include('partials.verified-badge', ['speaker' => $speaker])
        @if($speaker->isPremium())<span class="badge-premium">প্রিমিয়াম</span>@endif
        @foreach($speaker->topicLabels() as $topic)
            <span class="badge-soft">{{ $topic }}</span>
        @endforeach
    </div>
    @if($speaker->bio)
        <p class="mt-3 line-clamp-2 text-sm leading-relaxed text-stone-600">{{ $speaker->bio }}</p>
    @endif
    <div class="min-h-4 flex-1" aria-hidden="true"></div>
    <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 border-t border-line pt-4 text-sm">
        <span class="text-stone-600">ফি: <strong class="font-bold text-emerald-950">{{ $speaker->feeLabel() }}</strong></span>
        @if($speaker->averageRating())
            <span class="text-stone-600">গড় রেটিং: <strong class="font-bold text-emerald-950">{{ $speaker->averageRating() }} / ৫</strong></span>
        @endif
        <a href="{{ route('speakers.show', $speaker->slug) }}" class="btn-primary btn-sm">প্রোফাইল দেখুন</a>
    </div>
</article>

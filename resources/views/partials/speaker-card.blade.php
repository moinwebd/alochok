<article class="rounded-lg border border-line bg-white p-5" data-reveal>
    <div class="flex items-start gap-4">
        @if($speaker->photo_path)
            <img src="{{ Storage::url($speaker->photo_path) }}" alt="{{ $speaker->name }}" class="h-16 w-16 rounded-full object-cover" loading="lazy">
        @else
            <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xl font-bold text-emerald-900" aria-hidden="true">{{ mb_substr($speaker->name, 0, 1) }}</span>
        @endif
        <div class="min-w-0">
            <h3 class="text-lg font-semibold leading-snug">
                <a href="{{ route('speakers.show', $speaker->slug) }}" class="hover:underline">{{ $speaker->name }}</a>
            </h3>
            @if($speaker->designation)<p class="text-sm text-stone-600">{{ $speaker->designation }}</p>@endif
            <p class="text-sm text-stone-500">{{ $speaker->categoryLabel() }}</p>
            <p class="text-sm text-stone-500">{{ $speaker->institution ?? '' }} @if($speaker->district) · {{ $speaker->district->label() }} @endif</p>
            <div class="mt-2 flex flex-wrap gap-1.5">
                @include('partials.verified-badge', ['speaker' => $speaker])
                @if($speaker->isPremium())<span class="rounded-full bg-gold px-2 py-0.5 text-xs font-bold text-emerald-950">প্রিমিয়াম</span>@endif
                @foreach($speaker->topicLabels() as $topic)
                    <span class="badge-soft">{{ $topic }}</span>
                @endforeach
            </div>
        </div>
    </div>
    @if($speaker->bio)
        <p class="mt-3 line-clamp-2 text-sm leading-relaxed text-stone-600">{{ $speaker->bio }}</p>
    @endif
    <div class="mt-4 flex items-center justify-between gap-2 text-sm">
        <span class="text-stone-600">ফি: <strong class="text-ink">{{ $speaker->feeLabel() }}</strong></span>
        @if($speaker->averageRating())
            <span>গড় রেটিং: <strong>{{ $speaker->averageRating() }} / ৫</strong></span>
        @endif
        <a href="{{ route('speakers.show', $speaker->slug) }}" class="btn-primary btn-sm">প্রোফাইল দেখুন</a>
    </div>
</article>

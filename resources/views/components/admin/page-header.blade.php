@props(['eyebrow' => 'অ্যাডমিন প্যানেল', 'title', 'subtitle' => null, 'backUrl' => null, 'backLabel' => null])

{{-- One header pattern for every admin page: optional back link,
     eyebrow, title, one-line subtitle, optional actions on the right. --}}
<div>
    @if($backUrl)
        <a href="{{ $backUrl }}" class="admin-back-link">← {{ $backLabel ?? 'ফিরে যান' }}</a>
    @endif
    <div class="flex flex-wrap items-start justify-between gap-4 {{ $backUrl ? 'mt-2' : '' }}">
        <div class="min-w-0">
            <p class="eyebrow">{{ $eyebrow }}</p>
            <h1 class="mt-1 break-words text-3xl font-bold text-emerald-950">{{ $title }}</h1>
            @if($subtitle)
                <p class="mt-1 max-w-2xl leading-relaxed text-stone-600">{{ $subtitle }}</p>
            @endif
            {{ $slot }}
        </div>
        @isset($actions)
            <div class="flex flex-wrap gap-2">{{ $actions }}</div>
        @endisset
    </div>
</div>

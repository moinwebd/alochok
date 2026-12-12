@props([
    'percent' => null,
    'missing' => [],
    'statusLabel' => null,
    'statusNote' => null,
    'actionLabel' => null,
    'actionUrl' => null,
])

<section class="card p-5 sm:p-6" data-profile-completion aria-labelledby="profile-completion-title">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h2 id="profile-completion-title" class="text-lg font-bold text-emerald-950">প্রোফাইল সম্পূর্ণতা</h2>
            @if($statusLabel)
                <p class="mt-1 text-sm text-stone-600">যাচাই অবস্থা: <strong class="text-emerald-900">{{ $statusLabel }}</strong></p>
            @endif
        </div>
        @if($percent !== null)
            <p class="text-3xl font-bold leading-none text-emerald-800">{{ $percent }}%</p>
        @endif
    </div>

    @if($percent !== null)
        <div class="mt-4 h-2.5 overflow-hidden rounded-full bg-emerald-100" role="progressbar"
             aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100"
             aria-label="প্রোফাইল {{ $percent }} শতাংশ সম্পূর্ণ">
            <div class="h-full rounded-full bg-emerald-700 transition-[width] duration-500" style="width: {{ max(0, min(100, $percent)) }}%"></div>
        </div>
    @endif

    @if($statusNote)
        <p class="mt-3 text-sm leading-relaxed text-stone-600">{{ $statusNote }}</p>
    @endif

    @if(! empty($missing))
        <p class="mt-4 text-sm font-semibold text-stone-700">যা এখনো বাকি:</p>
        <ul class="mt-2 flex flex-wrap gap-1.5">
            @foreach($missing as $item)
                <li class="rounded-full bg-amber-100 px-2.5 py-1 text-[13px] font-medium text-amber-900">{{ $item }}</li>
            @endforeach
        </ul>
    @elseif($percent !== null)
        <p class="mt-4 flex items-center gap-2 text-sm font-semibold text-emerald-800">
            <x-dashboard.icon name="check" class="h-5 w-5" /> সব তথ্য দেওয়া আছে।
        </p>
    @endif

    @if($actionLabel && $actionUrl)
        <a href="{{ $actionUrl }}" class="btn-primary btn-sm mt-5">{{ $actionLabel }}</a>
    @endif
</section>

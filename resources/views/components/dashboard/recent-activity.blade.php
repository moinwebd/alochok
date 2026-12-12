@props(['activities' => []])

<section class="card p-5 sm:p-6" data-recent-activity aria-labelledby="recent-activity-title">
    <div class="flex items-center justify-between gap-3">
        <h2 id="recent-activity-title" class="text-lg font-bold text-emerald-950">সাম্প্রতিক কার্যক্রম</h2>
        <x-dashboard.icon name="activity" class="h-5 w-5 text-emerald-700" />
    </div>

    @if(empty($activities))
        <p class="mt-4 rounded-xl bg-stone-50 px-4 py-5 text-sm leading-relaxed text-stone-600">
            এখনো কোনো কার্যক্রম নেই। বুকিং অনুরোধ, বার্তা বা বিজ্ঞপ্তি এলে এখানে দেখা যাবে।
        </p>
    @else
        <ul class="mt-3 divide-y divide-line">
            @foreach($activities as $activity)
                <li>
                    <a href="{{ $activity['url'] }}" class="flex min-h-11 items-start gap-3 rounded-lg px-2 py-3 transition hover:bg-emerald-50">
                        <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-800">
                            <x-dashboard.icon :name="$activity['icon']" class="h-4.5 w-4.5" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[15px] font-semibold text-emerald-950">{{ $activity['title'] }}</span>
                            @if(! empty($activity['meta']))
                                <span class="block truncate text-sm text-stone-500">{{ $activity['meta'] }}</span>
                            @endif
                        </span>
                        <time class="shrink-0 text-[13px] text-stone-500" datetime="{{ $activity['at']->toIso8601String() }}">
                            {{ $activity['at']->diffForHumans() }}
                        </time>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</section>

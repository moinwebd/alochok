{{--
    Month calendar. Expects: $month (Carbon, first of month), $slots (keyed
    collection date string => ScheduleSlot), $speaker, $linkBooking (bool:
    free days link to the booking form on the profile page), $interactive
    (bool, speaker dashboard: days respond to clicks — free/blocked days
    fill the block form below via JS, booked/pending days link to the
    booking detail; past days stay inert). Optional $calendarBaseUrl:
    page URL the month links point at (needed when this partial is
    rendered inside a POST response, where the request URL is the
    form action, not the calendar page).

    Month links are plain ?month= links (no-JS fallback); app.js
    intercepts them and swaps only this partial via fetch
    (X-Calendar-Fragment), so navigation needs no full refresh.
--}}
@php
    $start = $month->copy()->startOfMonth();
    // Week starts Saturday (Bangladesh).
    $firstDow = $start->dayOfWeek; // 0 Sun .. 6 Sat
    $offset = ($firstDow + 1) % 7;
    $daysInMonth = $start->daysInMonth;
    $prev = $start->copy()->subMonth();
    $next = $start->copy()->addMonth();
    $minMonth = today()->startOfMonth();
    $maxMonth = today()->addMonths(24)->startOfMonth();
    $statusClass = [
        'free' => 'bg-emerald-50 text-emerald-900',
        'pending' => 'bg-amber-100 text-amber-900',
        'booked' => 'bg-emerald-800 text-white',
        'blocked' => 'bg-stone-200 text-stone-500',
        'past' => 'bg-stone-50 text-stone-400',
        'partial' => 'bg-teal-100 text-teal-900 ring-1 ring-teal-300',
    ];
    $statusLabel = ['free' => 'ফাঁকা', 'pending' => 'ঝুলে আছে', 'booked' => 'বুকড', 'blocked' => 'বন্ধ', 'past' => 'গত', 'partial' => 'আংশিক বুকড — আরও অনুরোধ করা যাবে'];
    // Month-link target: the calendar page itself. Query params of
    // the current page (e.g. speaker_id) are kept, except month and
    // the fragment marker. Only the query string is read, never the
    // POST body, so a block-form response cannot leak form fields
    // (or the CSRF token) into the links.
    $calendarBase = $calendarBaseUrl ?? request()->url();
    $calendarQuery = collect(request()->query())->except(['month', 'fragment'])->all();
    $monthUrl = fn ($target) => $calendarBase.'?'.http_build_query(array_merge($calendarQuery, ['month' => $target->format('Y-m')])).(! empty($anchor) ? '#'.$anchor : '');
@endphp
<div class="rounded-lg border border-line bg-white p-4" data-calendar data-calendar-month="{{ $start->format('Y-m') }}">
    <div class="mb-3 flex items-center justify-between">
        @if($prev->greaterThanOrEqualTo($minMonth))
            <a href="{{ $monthUrl($prev) }}" data-calendar-nav="prev" rel="prev" class="btn-outline btn-sm">← {{ $prev->locale('bn')->isoFormat('MMMM YYYY') }}</a>
        @else
            <span></span>
        @endif
        <h3 class="text-lg font-semibold" data-calendar-title tabindex="-1">{{ $month->locale('bn')->isoFormat('MMMM YYYY') }}</h3>
        @if($next->lessThanOrEqualTo($maxMonth))
            <a href="{{ $monthUrl($next) }}" data-calendar-nav="next" rel="next" class="btn-outline btn-sm">{{ $next->locale('bn')->isoFormat('MMMM YYYY') }} →</a>
        @else
            <span></span>
        @endif
    </div>
    <div class="grid grid-cols-7 gap-1 text-center text-xs font-semibold text-stone-500">
        <span>শনি</span><span>রবি</span><span>সোম</span><span>মঙ্গল</span><span>বুধ</span><span>বৃহঃ</span><span>শুক্র</span>
    </div>
    <div class="mt-1 grid grid-cols-7 gap-1">
        @for($i = 0; $i < $offset; $i++)
            <span></span>
        @endfor
        @for($day = 1; $day <= $daysInMonth; $day++)
            @php
                $date = $start->copy()->day($day);
                $key = $date->toDateString();
                $slot = $slots->get($key);
                // Compare by calendar day: today at midnight is already
                // "past" for isPast(), which hid today's booked/blocked
                // state and district. Only days before today are past.
                $status = $date->lessThan(today()) ? 'past' : ($slot ? $slot->status : 'free');
                // M5: multi-per-day day with capacity left is
                // honestly "partial", and still bookable publicly.
                if (! ($interactive ?? false) && $status !== 'past'
                    && isset(($partialDates ?? [])[$key])) {
                    $status = 'partial';
                }
                // District is public only on booked days — never in
                // a pending/partial day's title.
                $district = $status === 'booked' ? $slot?->district : null;
            @endphp
            @if(($linkBooking ?? false) && in_array($status, ['free', 'partial'], true))
                <a href="#booking-form" data-book-date="{{ $key }}" class="{{ $statusClass[$status] }} flex min-h-11 flex-col items-center justify-center rounded-md px-1 py-1 text-sm hover:ring-2 hover:ring-emerald-700" title="{{ $statusLabel[$status] }}">
                    <span>{{ $day }}</span>
                </a>
            @elseif(($interactive ?? false) && $status !== 'past')
                @php
                    $dayClass = $statusClass[$status].' flex min-h-11 w-full cursor-pointer flex-col items-center justify-center rounded-md px-1 py-1 text-sm hover:ring-2 hover:ring-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700';
                    // Imported booked day: no booking behind it, so the
                    // click fills the "free it again" form instead.
                    $isImported = $status === 'booked' && $slot && ! $slot->booking_id && $slot->note === 'imported';
                @endphp
                @if($status === 'free' || $status === 'blocked' || $isImported)
                    <button type="button" data-calendar-day data-date="{{ $key }}" data-action="{{ $status === 'free' ? 'block' : 'unblock' }}" aria-pressed="false" class="{{ $dayClass }}" title="{{ $status === 'free' ? 'ফাঁকা — ক্লিক করলে এই তারিখ বন্ধ করার ফর্মে বসবে' : ($isImported ? 'তুলে আনা বুকড তারিখ — ক্লিক করলে আবার ফাঁকা করার ফর্মে বসবে' : 'বন্ধ — ক্লিক করলে আবার ফাঁকা করার ফর্মে বসবে') }}">
                        <span>{{ $day }}</span>
                        @if($status === 'booked' && $district)
                            <span class="max-w-full truncate text-[10px] leading-tight">{{ $district }}</span>
                        @endif
                    </button>
                @elseif($slot?->booking_id)
                    <a href="{{ route('bookings.show', $slot->booking_id) }}" data-calendar-day data-date="{{ $key }}" data-action="detail" class="{{ $dayClass }}" title="{{ $statusLabel[$status] }} — ক্লিক করলে বুকিংয়ের বিস্তারিত খুলবে@if($status === 'booked' && $district) ({{ $district }})@endif">
                        <span>{{ $day }}</span>
                        @if($status === 'booked' && $district)
                            <span class="max-w-full truncate text-[10px] leading-tight">{{ $district }}</span>
                        @endif
                    </a>
                @elseif($status === 'pending')
                    <a href="#requests" data-calendar-day data-date="{{ $key }}" data-action="requests" class="{{ $dayClass }}" title="অনুরোধ ঝুলে আছে — ক্লিক করলে বুকিং অনুরোধের তালিকায় যাবে">
                        <span>{{ $day }}</span>
                    </a>
                @else
                    {{-- Booked with no booking behind it and not imported:
                         nothing safe to open, stays inert. --}}
                    <span class="{{ $statusClass[$status] }} flex min-h-11 flex-col items-center justify-center rounded-md px-1 py-1 text-sm" title="{{ $statusLabel[$status] }}@if($status === 'booked' && $district) — {{ $district }} @endif">
                        <span>{{ $day }}</span>
                        @if($status === 'booked' && $district)
                            <span class="max-w-full truncate text-[10px] leading-tight">{{ $district }}</span>
                        @endif
                    </span>
                @endif
            @else
                <span class="{{ $statusClass[$status] }} flex min-h-11 flex-col items-center justify-center rounded-md px-1 py-1 text-sm" title="{{ $statusLabel[$status] }}@if($status === 'booked' && $district) — {{ $district }} @endif">
                    <span>{{ $day }}</span>
                    @if($status === 'booked' && $district)
                        <span class="max-w-full truncate text-[10px] leading-tight">{{ $district }}</span>
                    @endif
                </span>
            @endif
        @endfor
    </div>
    <div class="mt-3 flex flex-wrap gap-3 text-xs text-stone-600">
        <span><span class="inline-block h-3 w-3 rounded-sm bg-emerald-50 ring-1 ring-emerald-200"></span> ফাঁকা</span>
        <span><span class="inline-block h-3 w-3 rounded-sm bg-amber-100"></span> অনুরোধ ঝুলে আছে</span>
        <span><span class="inline-block h-3 w-3 rounded-sm bg-emerald-800"></span> বুকড</span>
        <span><span class="inline-block h-3 w-3 rounded-sm bg-stone-200"></span> বন্ধ</span>
        <span><span class="inline-block h-3 w-3 rounded-sm bg-stone-50 ring-1 ring-stone-200"></span> গত</span>
        @if(! empty($partialDates))<span><span class="inline-block h-3 w-3 rounded-sm bg-teal-100 ring-1 ring-teal-300"></span> আংশিক বুকড — আরও অনুরোধ করা যাবে</span>@endif
    </div>
    <p class="mt-2 text-xs text-stone-500">ক্যালেন্ডার আজ থেকে আগামী ২৪ মাস পর্যন্ত দেখা যায়। বুকড দিনে শুধু জেলা দেখানো হয় — আয়োজকের নাম কখনো দেখানো হয় না।</p>
</div>

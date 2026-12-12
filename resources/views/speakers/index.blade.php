@extends('layouts.app')

@section('title', 'বক্তাদের তালিকা | আলোচক')
@section('meta_description', 'যাচাইকৃত বক্তা ও উপদেষ্টা খুঁজুন বিভাগ, বিষয়, জেলা, ফি এবং অনুষ্ঠানের তারিখ ধরে। প্রতিটি প্রোফাইলে যাচাই, ডেমো ও ২৪ মাসের শিডিউল দেখুন।')
@section('canonical', route('speakers.index'))

@push('head')
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => collect($faqs)->map(fn ($faq) => [
            '@type' => 'Question',
            'name' => $faq['question'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
        ])->all(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
<header class="max-w-3xl pt-2 sm:pt-5">
    <p class="eyebrow">যাচাই করা বক্তা · বাংলাদেশ</p>
    <h1 class="mt-2 text-3xl font-bold leading-[1.3] text-emerald-950 sm:text-4xl">বক্তাদের তালিকা</h1>
    <p class="mt-2 text-[15px] leading-relaxed text-stone-600 sm:text-base">
        সবাই যাচাইকৃত। নাম, বিভাগ, বিষয়, জেলা, ফি বা অনুষ্ঠানের তারিখ ধরে ছাঁকুন — প্রোফাইলে ডেমো আর আগামী ২৪ মাসের শিডিউল দেখে সিদ্ধান্ত নিন।
    </p>
</header>

@include('partials.ad-slot', ['slot' => 'speaker-list-top'])

{{-- Premium strip: guaranteed labelled placement at the top of the
     directory for the whole paid period (basic quality gate only:
     published + verified + photo/bio/topics/fee filled). Order
     inside rotates daily. The main list below stays fair for
     everyone — premium buys no position there. --}}
@if($showDiscoverySections && $premiumSpeakers->isNotEmpty())
    <section class="mt-8" aria-labelledby="premium-speakers-title">
        <div class="section-head">
            <div>
                <p class="eyebrow">প্রিমিয়াম প্রোফাইল</p>
                <h2 id="premium-speakers-title" class="mt-1 text-2xl font-bold text-emerald-950 sm:text-3xl">প্রিমিয়াম বক্তা</h2>
            </div>
            <p class="max-w-sm text-sm leading-relaxed text-stone-600">প্রিমিয়াম বক্তাদের জন্য নির্ধারিত জায়গা — সবাই যাচাইকৃত ও সম্পূর্ণ প্রোফাইলসহ। মূল তালিকার ক্রম সবার জন্য একই নিয়মে হয়।</p>
        </div>
        <div class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
            @foreach($premiumSpeakers as $speaker)
                @include('partials.speaker-card', ['speaker' => $speaker, 'delay' => $loop->index * 60])
            @endforeach
        </div>
    </section>
@endif

<form method="GET" action="{{ route('speakers.index') }}" class="mt-6" data-directory-filters aria-label="বক্তা খোঁজা ও ছাঁকনি">
    {{-- Prominent quick search. Category and subject deliberately
         live only in the sidebar; district, fee and date mirror the
         sidebar controls and are synchronised by JS. On submit the
         mirrored top controls are disabled, so the sidebar values
         are the single submitted source of truth. --}}
    <section class="search-card" aria-label="দ্রুত খোঁজ">
        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_auto] lg:items-end">
            <div class="min-w-0 sm:col-span-2 lg:col-span-1">
                <label for="directory-q" class="mb-1 block px-1 text-xs font-bold tracking-wide text-stone-600">বক্তার নাম</label>
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input id="directory-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="বাংলা বা ইংরেজি নাম লিখুন" autocomplete="off" class="search-field pl-11" data-filter-q>
                </div>
            </div>
            <div class="min-w-0">
                <label for="directory-district-top" class="mb-1 block px-1 text-xs font-bold tracking-wide text-stone-600">জেলা</label>
                <select id="directory-district-top" name="district" class="search-field" data-sync-source="district" data-duplicate-filter>
                    <option value="">সব জেলা</option>
                    @foreach($districts as $district)
                        <option value="{{ $district->id }}" @selected($filters['district_id'] === $district->id)>{{ $district->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0">
                <label for="directory-fee-top" class="mb-1 block px-1 text-xs font-bold tracking-wide text-stone-600">বক্তার ফি</label>
                <select id="directory-fee-top" name="fee_type" class="search-field" data-sync-source="fee" data-duplicate-filter>
                    <option value="">সব ধরন</option>
                    @foreach($feeTypes as $key => $label)
                        <option value="{{ $key }}" @selected($filters['fee_type'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0">
                <label for="directory-date-top" class="mb-1 block px-1 text-xs font-bold tracking-wide text-stone-600">এই তারিখে ফাঁকা</label>
                <input id="directory-date-top" type="date" name="date" value="{{ $filters['date'] }}" min="{{ today()->toDateString() }}" max="{{ today()->addMonths(24)->endOfMonth()->toDateString() }}" class="search-field" data-sync-source="date" data-duplicate-filter>
            </div>
            <button type="submit" class="btn-primary min-h-12 px-6 sm:col-span-2 lg:col-span-1">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                খুঁজুন
            </button>
        </div>
    </section>

    <div class="directory-layout">
        <input id="directory-filter-toggle" type="checkbox" class="directory-filter-toggle sr-only" data-filter-toggle aria-label="ফিল্টার প্যানেল খুলুন বা বন্ধ করুন">
        <label for="directory-filter-toggle" class="directory-filter-overlay" aria-hidden="true"></label>

        <aside class="directory-sidebar" aria-label="বক্তার ফিল্টার" data-filter-panel>
            <div class="flex items-center justify-between gap-3 px-5 pb-3 pt-5">
                <div>
                    <h2 class="text-lg font-bold leading-snug text-emerald-950">ফিল্টার</h2>
                    <p class="text-sm text-stone-600"><span data-active-filter-count>{{ $activeFilterCount }}</span>টি সক্রিয় ছাঁকনি</p>
                </div>
                <label for="directory-filter-toggle" class="btn-outline btn-sm cursor-pointer lg:hidden" data-filter-close>
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                    বন্ধ করুন
                </label>
            </div>

            <div class="mx-5 flex gap-3 rounded-xl bg-emerald-100 px-4 py-3 text-sm leading-relaxed text-emerald-950 ring-1 ring-emerald-200">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l7 3v5c0 4.6-2.9 7.7-7 10-4.1-2.3-7-5.4-7-10V6l7-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                <p><strong>সবাই যাচাইকৃত।</strong> এই তালিকায় শুধু প্রকাশিত ও যাচাই পার করা প্রোফাইলই আসে।</p>
            </div>

            <div class="px-5 pb-5">
                <details class="directory-filter-section" open>
                    <summary>
                        <span>বিভাগ</span>
                        <svg class="directory-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="pb-3">
                        @foreach($categories as $key => $label)
                            <label class="directory-option" for="directory-category-{{ $key }}">
                                <input id="directory-category-{{ $key }}" type="checkbox" name="category[]" value="{{ $key }}" @checked(in_array($key, $filters['categories'], true)) data-category-filter>
                                <span class="min-w-0 flex-1">{{ $label }}</span>
                                <span class="directory-count" aria-label="{{ $categoryCounts[$key] ?? 0 }} জন">{{ $categoryCounts[$key] ?? 0 }}</span>
                            </label>
                        @endforeach
                    </div>
                </details>

                <details class="directory-filter-section" open>
                    <summary>
                        <span>বিষয়</span>
                        <svg class="directory-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="pb-3">
                        <p class="px-2 pb-1 text-[13px] leading-relaxed text-stone-600">বিভাগ বাছলে সেই বিভাগের বিষয়গুলোই দেখাবে। একাধিক বিষয় বাছা যাবে।</p>
                        @foreach($topicGroups as $categoryKey => $topics)
                            <div data-topic-group="{{ $categoryKey }}" @class(['hidden' => $filters['categories'] !== [] && ! in_array($categoryKey, $filters['categories'], true)])>
                                <h3 class="px-2 pb-1 pt-3 text-xs font-bold tracking-wide text-stone-600">{{ $categories[$categoryKey] }}</h3>
                                @foreach($topics as $key => $label)
                                    <label class="directory-option" for="directory-topic-{{ $categoryKey }}-{{ $key }}">
                                        <input id="directory-topic-{{ $categoryKey }}-{{ $key }}" type="checkbox" name="topic[]" value="{{ $key }}" @checked(in_array($key, $filters['topics'], true)) data-topic-filter>
                                        <span class="min-w-0 flex-1">{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </details>

                <details class="directory-filter-section" open>
                    <summary>
                        <span>জেলা</span>
                        <svg class="directory-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="pb-3">
                        <label for="directory-district-search" class="sr-only">জেলার নাম দিয়ে খুঁজুন</label>
                        <div class="relative mb-2">
                            <svg class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                            <input id="directory-district-search" type="search" placeholder="৬৪ জেলার মধ্যে খুঁজুন" autocomplete="off" class="field min-h-11 pl-10" data-district-search>
                        </div>
                        <div class="directory-district-list" data-district-list>
                            <label class="directory-option" for="directory-district-all" data-district-option data-search-text="সব জেলা all districts">
                                <input id="directory-district-all" type="radio" name="district" value="" @checked(! $filters['district_id']) data-sync-target="district">
                                <span class="min-w-0 flex-1">সব জেলা</span>
                            </label>
                            @foreach($districts as $district)
                                <label class="directory-option" for="directory-district-{{ $district->id }}" data-district-option data-search-text="{{ mb_strtolower($district->name.' '.$district->name_en) }}">
                                    <input id="directory-district-{{ $district->id }}" type="radio" name="district" value="{{ $district->id }}" @checked($filters['district_id'] === $district->id) data-sync-target="district">
                                    <span class="min-w-0 flex-1">{{ $district->label() }}</span>
                                </label>
                            @endforeach
                            <p class="hidden px-2 py-3 text-sm text-stone-600" data-district-empty>এই নামে কোনো জেলা পাওয়া যায়নি।</p>
                        </div>
                    </div>
                </details>

                <details class="directory-filter-section" open>
                    <summary>
                        <span>বক্তার ফি</span>
                        <svg class="directory-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="pb-3">
                        <label class="directory-option" for="directory-fee-all">
                            <input id="directory-fee-all" type="radio" name="fee_type" value="" @checked(! $filters['fee_type']) data-sync-target="fee">
                            <span class="min-w-0 flex-1">সব ধরন</span>
                        </label>
                        @foreach($feeTypes as $key => $label)
                            <label class="directory-option" for="directory-fee-{{ $key }}">
                                <input id="directory-fee-{{ $key }}" type="radio" name="fee_type" value="{{ $key }}" @checked($filters['fee_type'] === $key) data-sync-target="fee">
                                <span class="min-w-0 flex-1">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </details>

                <details class="directory-filter-section" open>
                    <summary>
                        <span>উপলব্ধতা</span>
                        <svg class="directory-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="pb-4">
                        <label for="directory-date-sidebar" class="field-label">এই তারিখে ফাঁকা</label>
                        <input id="directory-date-sidebar" type="date" name="date" value="{{ $filters['date'] }}" min="{{ today()->toDateString() }}" max="{{ today()->addMonths(24)->endOfMonth()->toDateString() }}" class="field min-h-11" data-sync-target="date">
                        <p class="field-hint">আগামী ২৪ মাসের শিডিউল থেকে ছাঁকা হবে।</p>
                    </div>
                </details>

                <details class="directory-filter-section">
                    <summary>
                        <span>আরও ছাঁকনি</span>
                        <svg class="directory-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="space-y-3 pb-4">
                        <div>
                            <label for="directory-division" class="field-label">ভৌগোলিক বিভাগ</label>
                            <select id="directory-division" name="division" class="field min-h-11" data-filter-division>
                                <option value="">সব বিভাগ</option>
                                @foreach($divisions as $division)
                                    <option value="{{ $division->id }}" @selected($filters['division_id'] === $division->id)>{{ $division->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <label class="directory-option" for="directory-online">
                            <input id="directory-online" type="checkbox" name="online" value="1" @checked($filters['online']) data-filter-online>
                            <span class="min-w-0 flex-1">শুধু অনলাইনে আলোচনা করেন</span>
                        </label>
                    </div>
                </details>

                <div class="sticky bottom-0 -mx-1 bg-white px-1 pb-1 pt-4">
                    <button type="submit" class="btn-primary w-full">ফিল্টার প্রয়োগ করুন</button>
                    <a href="{{ route('speakers.index') }}" class="btn-outline mt-2 w-full">সব ফিল্টার মুছুন</a>
                </div>
            </div>
        </aside>

        <section class="min-w-0" aria-label="বক্তার ফলাফল">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <label for="directory-filter-toggle" class="btn-outline cursor-pointer lg:hidden" data-filter-open aria-expanded="false">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4"/></svg>
                    ফিল্টার
                    <span class="directory-count" data-active-filter-count>{{ $activeFilterCount }}</span>
                </label>
                <p class="text-[15px] text-stone-600" aria-live="polite">
                    @if($speakers->total() > 0)
                        মোট <strong class="font-bold text-emerald-950">{{ $speakers->total() }}</strong> জন বক্তা
                        <span class="text-stone-500">({{ $speakers->firstItem() }}–{{ $speakers->lastItem() }} দেখানো হচ্ছে)</span>
                    @else
                        কোনো বক্তা পাওয়া যায়নি
                    @endif
                </p>
                @if($activeFilterCount > 0)
                    <a href="{{ route('speakers.index') }}" class="inline-flex min-h-11 items-center font-bold text-emerald-800 underline decoration-emerald-700/40 underline-offset-4 hover:text-emerald-700">সব মুছুন</a>
                @endif
            </div>

            @if($activeChips !== [])
                <ul class="mt-3 flex flex-wrap gap-2" aria-label="সক্রিয় ফিল্টার">
                    @foreach($activeChips as $chip)
                        <li>
                            <a href="{{ $chip['url'] }}" class="directory-chip" aria-label="{{ $chip['label'] }} ফিল্টার সরান">
                                <span>{{ $chip['label'] }}</span>
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if($speakers->isEmpty())
                <div class="empty-state mt-5">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5M8.5 11h5"/></svg>
                    <h2 class="text-lg font-bold text-emerald-950">এই ছাঁকনিতে কোনো বক্তা পাওয়া যায়নি</h2>
                    <p class="max-w-md text-[15px] leading-relaxed text-stone-600">নামের বানান মিলিয়ে দেখুন, অথবা একটি-দুটি ফিল্টার কমিয়ে আবার চেষ্টা করুন।</p>
                    <a href="{{ route('speakers.index') }}" class="btn-primary mt-2">সব ফিল্টার মুছে সবাইকে দেখুন</a>
                </div>
            @else
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    @foreach($speakers as $speaker)
                        @include('partials.speaker-card', ['speaker' => $speaker, 'delay' => ($loop->index % 4) * 60])
                    @endforeach
                </div>
                <nav class="mt-7" aria-label="বক্তার তালিকার পৃষ্ঠা">
                    {{ $speakers->links() }}
                </nav>
            @endif
        </section>
    </div>
</form>

<section class="mt-14 border-t border-line pt-10" aria-labelledby="directory-stats-title">
    <div class="section-head">
        <div>
            <p class="eyebrow">ডিরেক্টরি এক নজরে</p>
            <h2 id="directory-stats-title" class="mt-1 text-2xl font-bold text-emerald-950">আসল সংখ্যাই দেখানো হয়</h2>
        </div>
        <p class="max-w-sm text-sm leading-relaxed text-stone-600">সংখ্যাগুলো প্রকাশিত ও যাচাইকৃত প্রোফাইলের বর্তমান ডেটাবেস হিসাব।</p>
    </div>
    <dl class="stat-band mt-6" data-reveal>
        <div class="px-3 text-center sm:px-4">
            <span class="stat-band-tick" aria-hidden="true"></span>
            <dd class="stat-band-num">{{ $stats['total'] }}</dd>
            <dt class="stat-band-label">যাচাইকৃত বক্তা</dt>
        </div>
        <div class="px-3 text-center sm:px-4">
            <span class="stat-band-tick" aria-hidden="true"></span>
            <dd class="stat-band-num">{{ $stats['districts'] }}</dd>
            <dt class="stat-band-label">জেলার বক্তা আছেন</dt>
        </div>
        <div class="px-3 text-center sm:px-4">
            <span class="stat-band-tick" aria-hidden="true"></span>
            <dd class="stat-band-num">{{ $stats['categories'] }}</dd>
            <dt class="stat-band-label">বিভাগে প্রোফাইল আছে</dt>
        </div>
    </dl>
</section>

@if($showDiscoverySections && $popularSpeakers->isNotEmpty())
    <section class="mt-14 border-t border-line pt-10" aria-labelledby="popular-speakers-title">
        <div class="section-head">
            <div>
                <p class="eyebrow">প্রকৃত আগ্রহের ভিত্তিতে</p>
                <h2 id="popular-speakers-title" class="mt-1 text-2xl font-bold text-emerald-950 sm:text-3xl">জনপ্রিয় বক্তা</h2>
            </div>
            <p class="max-w-sm text-sm leading-relaxed text-stone-600">নিশ্চিত বা সম্পন্ন বুকিং আগে, তারপর প্রোফাইল দেখার সংখ্যা ধরে সাজানো।</p>
        </div>
        <div class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
            @foreach($popularSpeakers as $speaker)
                @php
                    $metricParts = [];
                    if (($speaker->confirmed_bookings_count ?? 0) > 0) {
                        $metricParts[] = $speaker->confirmed_bookings_count.'টি নিশ্চিত/সম্পন্ন বুকিং';
                    }
                    if ($speaker->views_count > 0) {
                        $metricParts[] = $speaker->views_count.'বার প্রোফাইল দেখা হয়েছে';
                    }
                @endphp
                @include('partials.speaker-card', [
                    'speaker' => $speaker,
                    'delay' => $loop->index * 60,
                    'directoryMetric' => implode(' · ', $metricParts),
                ])
            @endforeach
        </div>
    </section>
@endif

@if($showDiscoverySections && $recentSpeakers->isNotEmpty())
    <section class="mt-14 border-t border-line pt-10" aria-labelledby="recent-speakers-title">
        <div class="section-head">
            <div>
                <p class="eyebrow">সদ্য প্রকাশিত প্রোফাইল</p>
                <h2 id="recent-speakers-title" class="mt-1 text-2xl font-bold text-emerald-950 sm:text-3xl">নতুন যুক্ত হওয়া বক্তা</h2>
            </div>
            <a href="{{ route('speakers.index') }}" class="section-more">
                পুরো তালিকা দেখুন
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
        </div>
        <div class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
            @foreach($recentSpeakers as $speaker)
                @include('partials.speaker-card', [
                    'speaker' => $speaker,
                    'delay' => $loop->index * 60,
                    'directoryMetric' => 'যুক্ত হয়েছেন '.$speaker->created_at->format('d M Y'),
                ])
            @endforeach
        </div>
    </section>
@endif

@if($showDiscoverySections && $directoryReviews->isNotEmpty())
    <section class="mt-14 border-t border-line pt-10" aria-labelledby="directory-reviews-title">
        <div class="section-head">
            <div>
                <p class="eyebrow">সম্পন্ন বুকিংয়ের পর</p>
                <h2 id="directory-reviews-title" class="mt-1 text-2xl font-bold text-emerald-950 sm:text-3xl">ব্যবহারকারীর অভিজ্ঞতা</h2>
            </div>
            <p class="max-w-sm text-sm leading-relaxed text-stone-600">শুধু অনুমোদিত ও প্রকৃত বুকিং থেকে আসা রিভিউই এখানে প্রকাশিত হয়।</p>
        </div>
        <div class="mt-6 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach($directoryReviews as $review)
                <article class="card flex h-full flex-col p-5" data-reveal data-reveal-delay="{{ $loop->index * 60 }}">
                    <div class="flex items-center justify-between gap-3">
                        <p class="font-bold text-emerald-950">{{ $review->rating }} / ৫</p>
                        <time class="text-sm text-stone-500" datetime="{{ $review->created_at->toDateString() }}">{{ $review->created_at->format('d M Y') }}</time>
                    </div>
                    @if($review->body)
                        <blockquote class="mt-3 line-clamp-4 flex-1 leading-relaxed text-stone-700">“{{ $review->body }}”</blockquote>
                    @else
                        <p class="mt-3 flex-1 leading-relaxed text-stone-600">আয়োজক রেটিং দিয়েছেন, লিখিত মন্তব্য দেননি।</p>
                    @endif
                    <footer class="mt-4 border-t border-line pt-4 text-sm leading-relaxed text-stone-600">
                        <p><strong class="text-emerald-950">{{ $review->organiser->name }}</strong> · আয়োজক</p>
                        <p>
                            বক্তা:
                            <a href="{{ route('speakers.show', $review->speaker->slug) }}" class="font-bold text-emerald-800 underline decoration-emerald-700/40 underline-offset-2 hover:text-emerald-700">{{ $review->speaker->name }}</a>
                            @if($review->speaker->district) · {{ $review->speaker->district->label() }} @endif
                        </p>
                    </footer>
                </article>
            @endforeach
        </div>
    </section>
@endif

<section class="mt-14 border-t border-line pt-10" aria-labelledby="directory-faq-title">
    <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
        <div>
            <p class="eyebrow">সাধারণ প্রশ্ন</p>
            <h2 id="directory-faq-title" class="mt-1 text-2xl font-bold text-emerald-950 sm:text-3xl">বক্তা খোঁজা ও বুকিং</h2>
            <p class="mt-3 max-w-sm leading-relaxed text-stone-600">যাচাই, ফি আর ৭২ ঘণ্টার বুকিং হোল্ড নিয়ে সবচেয়ে জরুরি উত্তরগুলো।</p>
            <a href="{{ route('how_verification_works') }}" class="section-more mt-3">
                যাচাইয়ের বিস্তারিত দেখুন
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
        </div>
        <div class="space-y-3">
            @foreach($faqs as $faq)
                <details class="directory-faq" @if($loop->first) open @endif>
                    <summary>
                        <span>{{ $faq['question'] }}</span>
                        <svg class="directory-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <p>{{ $faq['answer'] }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>

<section class="cta-band mt-14" data-reveal aria-labelledby="join-speaker-title">
    <div class="relative grid items-center gap-6 lg:grid-cols-[minmax(0,2fr)_auto]">
        <div>
            <p class="eyebrow">বক্তাদের জন্য</p>
            <h2 id="join-speaker-title" class="mt-1 text-2xl font-bold leading-snug text-emerald-950 sm:text-3xl">বক্তা হিসেবে যোগ দিন</h2>
            <p class="mt-2 max-w-2xl leading-relaxed text-stone-700">
                ভুয়া পেজের ভিড়ে নিজের আসল পরিচয় প্রমাণ করুন। নিবন্ধনের পর যাচাই আবেদন জমা দিন — পরিচয়, যোগ্যতা, প্রতিষ্ঠান ও অফিসিয়াল পেজ মিলিয়ে প্রোফাইল প্রকাশ করা হবে।
            </p>
        </div>
        <a href="{{ route('register') }}" class="btn-primary min-h-12 px-7">নিবন্ধন করে শুরু করুন</a>
    </div>
</section>
@endsection

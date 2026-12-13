@extends('layouts.app')

@section('title', 'বক্তাদের তালিকা | আলোচক')
@section('meta_description', 'যাচাইকৃত বক্তা ও উপদেষ্টা খুঁজুন ক্যাটাগরি, বিষয়, জেলা, ফি এবং অনুষ্ঠানের তারিখ ধরে। প্রতিটি প্রোফাইলে যাচাই, ডেমো ও ২৪ মাসের শিডিউল দেখুন।')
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
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
<h1 class="text-3xl font-bold leading-[1.3] text-emerald-950">বক্তাদের তালিকা</h1>
<p class="mt-1 text-stone-600">সবাই যাচাইকৃত। নাম, বিষয়, জেলা, ফি বা তারিখ ধরে ছাঁকুন।</p>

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

{{-- Previous directory layout (restored at Moin's request): one
     top filter card, then the card grid. No filter sidebar,
     drawer or chips bar. The backend still accepts array values
     and division/online parameters from shared links, but the
     visible form is exactly the six fields below. --}}
<form method="GET" action="{{ route('speakers.index') }}" class="mt-5 rounded-[14px] border border-line bg-white p-4 shadow-[0_1px_3px_rgba(18,61,53,0.05),0_12px_32px_rgba(18,61,53,0.06)] sm:p-5" data-directory-form aria-label="বক্তা খোঁজা ও ছাঁকনি">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div>
            <label for="q" class="mb-1 block text-[15px] font-semibold text-emerald-950">নাম দিয়ে খুঁজুন</label>
            <input id="q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="বাংলা বা ইংরেজি নাম" autocomplete="off" class="field min-h-12">
        </div>
        <div>
            <label for="category" class="mb-1 block text-[15px] font-semibold text-emerald-950">ক্যাটাগরি</label>
            <select id="category" name="category" class="field min-h-12" data-directory-category>
                <option value="">সব ক্যাটাগরি</option>
                @foreach($categories as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['categories'][0] ?? null) === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="topic" class="mb-1 block text-[15px] font-semibold text-emerald-950">বিষয়</label>
            <select id="topic" name="topic" class="field min-h-12" data-directory-topic data-topic-groups="{{ json_encode($topicGroups, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) }}">
                <option value="">সব বিষয়</option>
                @foreach($topics as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['topics'][0] ?? null) === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="district" class="mb-1 block text-[15px] font-semibold text-emerald-950">জেলা</label>
            <select id="district" name="district" class="field min-h-12">
                <option value="">সব জেলা</option>
                @foreach($districts as $district)
                    <option value="{{ $district->id }}" @selected($filters['district_id'] === $district->id)>{{ $district->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="fee_type" class="mb-1 block text-[15px] font-semibold text-emerald-950">ফি</label>
            <select id="fee_type" name="fee_type" class="field min-h-12">
                <option value="">সব ধরন</option>
                @foreach($feeTypes as $key => $label)
                    <option value="{{ $key }}" @selected($filters['fee_type'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="date" class="mb-1 block text-[15px] font-semibold text-emerald-950">এই তারিখে ফাঁকা</label>
            <input id="date" type="date" name="date" value="{{ $filters['date'] }}" min="{{ today()->toDateString() }}" max="{{ today()->addMonths(24)->endOfMonth()->toDateString() }}" class="field min-h-12">
        </div>
        <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-3">
            <button type="submit" class="btn-primary min-h-12 px-6">খুঁজুন</button>
            <a href="{{ route('speakers.index') }}" class="btn-outline min-h-12 px-5">সব দেখুন</a>
        </div>
    </div>
</form>

<section aria-label="বক্তার ফলাফল">
    @if($speakers->isEmpty())
        <div class="empty-state mt-6">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5M8.5 11h5"/></svg>
            <h2 class="text-lg font-bold text-emerald-950">এই ছাঁকনিতে কোনো বক্তা পাওয়া যায়নি</h2>
            <p class="max-w-md text-[15px] leading-relaxed text-stone-600">নামের বানান মিলিয়ে দেখুন, অথবা একটি-দুটি ফিল্টার কমিয়ে আবার চেষ্টা করুন।</p>
            <a href="{{ route('speakers.index') }}" class="btn-primary mt-2">সব ফিল্টার মুছে সবাইকে দেখুন</a>
        </div>
    @else
        <div class="mt-6 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach($speakers as $speaker)
                @include('partials.speaker-card', ['speaker' => $speaker, 'delay' => ($loop->index % 3) * 60])
            @endforeach
        </div>
        <nav class="mt-6" aria-label="বক্তার তালিকার পৃষ্ঠা">
            {{ $speakers->links() }}
        </nav>
    @endif
</section>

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

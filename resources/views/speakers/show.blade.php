@extends('layouts.app')

@section('title', $speaker->name.' | আলোচক')
@section('meta_description', $speaker->designation.' — '.$speaker->name.'. যাচাইকৃত প্রোফাইল, ডেমো ভিডিও ও ২ বছরের শিডিউল।')
@section('canonical', route('speakers.show', $speaker->slug))
@section('og_type', 'profile')
@section('og_title', $speaker->name.' — যাচাইকৃত বক্তা | আলোচক')
@section('og_description', trim(($speaker->designation ? $speaker->designation.'। ' : '').'আলোচকে যাচাইকৃত প্রোফাইল, ডেমো ভিডিও ও ২ বছরের শিডিউল ক্যালেন্ডার দেখুন।'))
@section('og_image', route('speakers.og', $speaker->slug))
@push('head')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Person',
    'name' => $speaker->name,
    'jobTitle' => $speaker->designation,
    'description' => $speaker->bio,
    'url' => route('speakers.show', $speaker->slug),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
@endpush
@section('content')
@php
    $youtubeEmbed = function (?string $url): ?string {
        if (! $url) {
            return null;
        }
        if (str_contains($url, 'youtube.com')) {
            parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $qs);
            return ! empty($qs['v']) ? 'https://www.youtube-nocookie.com/embed/'.$qs['v'] : null;
        }
        if (str_contains($url, 'youtu.be')) {
            $id = trim(parse_url($url, PHP_URL_PATH) ?? '', '/');
            return $id !== '' ? 'https://www.youtube-nocookie.com/embed/'.$id : null;
        }
        return null;
    };
    $embed = $youtubeEmbed($speaker->demo_video_url);
    $embed2 = $youtubeEmbed($speaker->demo_video_url_2);
    // Premium-gated extra demos (empty for free profiles).
    $extraDemoUrls = $speaker->extraDemoUrls();
    $canReview = auth()->check() ? \App\Models\Booking::where('speaker_id', $speaker->id)->where('organiser_id', auth()->id())->where('status', 'completed')->whereDoesntHave('review')->first() : null;
    $isOwnerSide = auth()->check() && auth()->user()->managesSpeaker($speaker);
@endphp

{{-- Compact profile header --}}
<header class="rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-6">
    <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
        @if($speaker->photo_path)
            <img src="{{ Storage::url($speaker->photo_path) }}" alt="{{ $speaker->name }}" class="h-24 w-24 shrink-0 rounded-full object-cover ring-4 ring-emerald-50">
        @else
            <span class="flex h-24 w-24 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-4xl font-bold text-emerald-900 ring-4 ring-emerald-50" aria-hidden="true">{{ mb_substr($speaker->name, 0, 1) }}</span>
        @endif
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-bold leading-tight text-emerald-950 sm:text-3xl">{{ $speaker->name }}</h1>
                @include('partials.verified-badge', ['speaker' => $speaker])
                @if($speaker->isPremium())<span class="rounded-full bg-gold px-3 py-1 text-xs font-bold text-emerald-950">প্রিমিয়াম</span>@endif
            </div>
            @if($speaker->designation)<p class="mt-1 text-base font-medium text-stone-700">{{ $speaker->designation }}</p>@endif
            @if($speaker->institution || $speaker->district)
                <p class="text-sm text-stone-500">{{ $speaker->institution ?? '' }}@if($speaker->district){{ $speaker->institution ? ' · ' : '' }}{{ $speaker->district->label() }}@if($speaker->division), {{ $speaker->division->label() }}@endif @endif</p>
            @endif
            @if($speaker->verified)
                <p class="mt-2 text-sm text-stone-600">
                    যাচাই হয়েছে: <strong>{{ $speaker->verified_at?->format('d M Y') }}</strong>
                    @if($speaker->verified_what)
                        · যা যাচাই হয়েছে: {{ implode(', ', array_map(fn ($w) => ['identity' => 'পরিচয়', 'degree' => 'ডিগ্রি', 'institution' => 'প্রতিষ্ঠান', 'social' => 'অফিসিয়াল পেজ'][$w] ?? $w, $speaker->verified_what)) }}
                    @endif
                    <a href="{{ route('how_verification_works') }}" class="font-medium text-emerald-800 underline">যাচাই কীভাবে হয়</a>
                </p>
            @endif
            <div class="mt-3 flex flex-wrap gap-1.5">
                @foreach($speaker->topicLabels() as $topic)
                    <span class="badge-soft">{{ $topic }}</span>
                @endforeach
                <span class="badge-soft">ফি: {{ $speaker->feeLabel() }}</span>
                @if($speaker->fee_type !== 'free' && $speaker->fee_inperson)
                    <span class="badge-soft">সরাসরি ফি: ৳{{ number_format($speaker->fee_inperson) }}</span>
                @endif
                @if($speaker->fee_type !== 'free' && $speaker->fee_online && $speaker->online_available)
                    <span class="badge-soft">অনলাইন ফি: ৳{{ number_format($speaker->fee_online) }}</span>
                @endif
                @if($speaker->online_available)<span class="badge-soft">অনলাইনে আলোচনা করেন</span>@endif
                @if($speaker->averageRating())<span class="badge-soft">গড় রেটিং {{ $speaker->averageRating() }} / ৫</span>@endif
            </div>
            <div class="mt-4 flex flex-wrap gap-2 text-sm">
                @unless($isOwnerSide)
                    <a href="#booking-form" class="btn-primary btn-sm">বুকিং অনুরোধ</a>
                @endunless
                @if($speaker->facebook_url)<a href="{{ $speaker->facebook_url }}" target="_blank" rel="noopener" class="btn-outline btn-sm">ফেসবুক পেজ</a>@endif
                @if($speaker->youtube_url)<a href="{{ $speaker->youtube_url }}" target="_blank" rel="noopener" class="btn-outline btn-sm">ইউটিউব চ্যানেল</a>@endif
                @if($speaker->showsWhatsapp())<a href="https://wa.me/{{ str_starts_with(ltrim($speaker->whatsapp_number), '0') ? '880'.substr(ltrim($speaker->whatsapp_number), 1) : preg_replace('/[^0-9]/', '', $speaker->whatsapp_number) }}" target="_blank" rel="noopener" class="btn-outline btn-sm">হোয়াটসঅ্যাপে যোগাযোগ করুন</a>@endif
            </div>
            <div class="mt-3">
                @include('partials.share-buttons', [
                    'shareUrl' => route('speakers.show', $speaker->slug),
                    'shareText' => $speaker->name.' — আলোচকে যাচাইকৃত বক্তার প্রোফাইল, ডেমো ও শিডিউল দেখুন:',
                ])
            </div>
        </div>
    </div>
</header>

@include('partials.ad-slot', ['slot' => 'speaker-profile', 'hideOnPremium' => $speaker->isPremium()])

<div class="mt-6 grid items-start gap-6 lg:grid-cols-3">
    {{-- Main column --}}
    <div class="min-w-0 space-y-6 lg:col-span-2">
        @if($speaker->bio || $speaker->education)
            <section class="rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-6">
                @if($speaker->bio)
                    <div class="flex items-center gap-2">
                        <span class="h-5 w-1 shrink-0 rounded bg-gold" aria-hidden="true"></span>
                        <h2 class="text-lg font-bold text-emerald-950">পরিচিতি</h2>
                    </div>
                    <p class="mt-3 whitespace-pre-line leading-relaxed text-stone-700">{{ $speaker->bio }}</p>
                @endif
                @if($speaker->education)
                    <div class="{{ $speaker->bio ? 'mt-6 border-t border-line pt-5' : '' }}">
                        <div class="flex items-center gap-2">
                            <span class="h-5 w-1 shrink-0 rounded bg-gold" aria-hidden="true"></span>
                            <h2 class="text-lg font-bold text-emerald-950">শিক্ষাগত যোগ্যতা</h2>
                        </div>
                        <ul class="mt-3 space-y-1.5 text-stone-700">
                            @foreach($speaker->education as $edu)
                                <li class="flex gap-2"><span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-700" aria-hidden="true"></span><span>{{ $edu['degree'] ?? '' }}@if(!empty($edu['institution'])) — {{ $edu['institution'] }}@endif @if(!empty($edu['year'])) ({{ $edu['year'] }})@endif</span></li>
                            @endforeach
                        </ul>
                        <p class="mt-2 text-xs text-stone-500">ডিগ্রির কাগজ যাচাই করা হয়েছে, তবে কাগজের ছবি কখনো প্রকাশ করা হয় না।</p>
                    </div>
                @endif
            </section>
        @endif

        @if($embed || $embed2 || $speaker->demo_video_url || $speaker->demo_video_url_2 || $speaker->demo_audio_url || ! empty($extraDemoUrls))
            <section class="rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-center gap-2">
                    <span class="h-5 w-1 shrink-0 rounded bg-gold" aria-hidden="true"></span>
                    <h2 class="text-lg font-bold text-emerald-950">আলোচনার ডেমো</h2>
                </div>
                @if($embed)
                    <div class="mt-4 aspect-video w-full overflow-hidden rounded-xl border border-line">
                        <iframe src="{{ $embed }}" title="ডেমো ভিডিও" class="h-full w-full" allowfullscreen loading="lazy"></iframe>
                    </div>
                @elseif($speaker->demo_video_url)
                    <p class="mt-3"><a href="{{ $speaker->demo_video_url }}" target="_blank" rel="noopener" class="font-medium text-emerald-800 underline">ডেমো ভিডিও দেখুন</a></p>
                @endif
                @if($embed2)
                    <div class="mt-4 aspect-video w-full overflow-hidden rounded-xl border border-line">
                        <iframe src="{{ $embed2 }}" title="দ্বিতীয় ডেমো ভিডিও" class="h-full w-full" allowfullscreen loading="lazy"></iframe>
                    </div>
                @elseif($speaker->demo_video_url_2)
                    <p class="mt-3"><a href="{{ $speaker->demo_video_url_2 }}" target="_blank" rel="noopener" class="font-medium text-emerald-800 underline">দ্বিতীয় ডেমো ভিডিও দেখুন</a></p>
                @endif
                @if($speaker->demo_audio_url)
                    <p class="mt-3"><a href="{{ $speaker->demo_audio_url }}" target="_blank" rel="noopener" class="font-medium text-emerald-800 underline">ডেমো অডিও শুনুন</a></p>
                @endif
                @foreach($extraDemoUrls as $extraUrl)
                    <p class="mt-3"><a href="{{ $extraUrl }}" target="_blank" rel="noopener" class="font-medium text-emerald-800 underline">বাড়তি ডেমো ভিডিও দেখুন</a></p>
                @endforeach
            </section>
        @endif

        @if($speaker->galleryImageUrls())
            <section class="rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-center gap-2">
                    <span class="h-5 w-1 shrink-0 rounded bg-gold" aria-hidden="true"></span>
                    <h2 class="text-lg font-bold text-emerald-950">গ্যালারি</h2>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach($speaker->galleryImageUrls() as $image)
                        <img src="{{ Storage::url($image) }}" alt="{{ $speaker->name }} — গ্যালারি" class="h-32 w-full rounded-xl border border-line object-cover" loading="lazy">
                    @endforeach
                </div>
            </section>
        @endif

        <section class="rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-center gap-2">
                <span class="h-5 w-1 shrink-0 rounded bg-gold" aria-hidden="true"></span>
                <h2 class="text-lg font-bold text-emerald-950">শিডিউল ক্যালেন্ডার — আগামী ২৪ মাস</h2>
            </div>
            <p class="mt-1 text-sm text-stone-500">ফাঁকা দিনে ক্লিক করলে বুকিং ফর্মে ওই তারিখ বসবে।</p>
            <div class="mt-4" data-calendar-wrap>
                <div data-calendar-swap>@include('partials.calendar', ['month' => $month, 'slots' => $slots, 'speaker' => $speaker, 'linkBooking' => true, 'partialDates' => $partialDates ?? [], 'calendarBaseUrl' => route('speakers.show', $speaker->slug)])</div>
                <p class="sr-only" role="status" aria-live="polite" data-calendar-live></p>
            </div>
        </section>

        <section class="rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-center gap-2">
                <span class="h-5 w-1 shrink-0 rounded bg-gold" aria-hidden="true"></span>
                <h2 class="text-lg font-bold text-emerald-950">রিভিউ</h2>
                @if($speaker->averageRating())<span class="badge-soft">গড় {{ $speaker->averageRating() }} / ৫</span>@endif
            </div>
            @if($reviews->isEmpty())
                <p class="mt-3 rounded-xl border border-dashed border-line bg-stone-50/60 px-4 py-4 text-sm leading-relaxed text-stone-600">এখনো কোনো রিভিউ প্রকাশিত হয়নি। রিভিউ দিতে পারেন শুধু যাঁর বুকিং সত্যিই হয়েছে।</p>
            @else
                <ul class="mt-4 space-y-3">
                    @foreach($reviews as $review)
                        <li class="rounded-xl bg-stone-50/80 p-4">
                            <p class="text-sm font-semibold text-emerald-950">{{ $review->organiser->name }} · {{ $review->rating }} / ৫</p>
                            @if($review->body)<p class="mt-1 text-sm leading-relaxed text-stone-700">{{ $review->body }}</p>@endif
                        </li>
                    @endforeach
                </ul>
            @endif
            @if($canReview)
                <form method="POST" action="{{ route('reviews.store', $canReview->id) }}" class="mt-4 rounded-xl border border-line p-4">
                    @csrf
                    <h3 class="font-semibold text-emerald-950">আপনার অভিজ্ঞতা জানান</h3>
                    <div class="mt-3 flex flex-wrap gap-3">
                        <div>
                            <label for="rating" class="text-sm font-medium">রেটিং *</label>
                            <select id="rating" name="rating" required class="mt-1 rounded-md border border-line px-3 py-2">
                                <option value="5">৫ — খুব ভালো</option>
                                <option value="4">৪ — ভালো</option>
                                <option value="3">৩ — মোটামুটি</option>
                                <option value="2">২ — খারাপ</option>
                                <option value="1">১ — খুব খারাপ</option>
                            </select>
                        </div>
                        <div class="min-w-0 flex-1 basis-56">
                            <label for="body" class="text-sm font-medium">মন্তব্য</label>
                            <textarea id="body" name="body" rows="2" class="mt-1 w-full rounded-md border border-line px-3 py-2"></textarea>
                        </div>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-4 text-sm">
                        <label class="flex items-center gap-2"><input type="checkbox" name="punctual" value="1"> সময়মতো এসেছেন</label>
                        <label class="flex items-center gap-2"><input type="checkbox" name="would_recommend" value="1"> অন্যদের সুপারিশ করব</label>
                        <label>যোগাযোগ
                            <select name="communication" class="ml-1 rounded-md border border-line px-2 py-1">
                                <option value="">—</option>
                                @for($i = 5; $i >= 1; $i--)<option value="{{ $i }}">{{ $i }} / ৫</option>@endfor
                            </select>
                        </label>
                    </div>
                    <button type="submit" class="btn-primary mt-3">রিভিউ জমা দিন</button>
                    <p class="mt-1 text-xs text-stone-500">রিভিউ অনুমোদনের পর প্রকাশিত হবে।</p>
                </form>
            @endif
        </section>

        <section class="rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-center gap-2">
                <span class="h-5 w-1 shrink-0 rounded bg-gold" aria-hidden="true"></span>
                <h2 class="text-lg font-bold text-emerald-950">প্রশ্নোত্তর</h2>
            </div>
            @if($publishedQuestions->isEmpty())
                <p class="mt-3 rounded-xl border border-dashed border-line bg-stone-50/60 px-4 py-4 text-sm leading-relaxed text-stone-600">এখনো কোনো প্রশ্নোত্তর প্রকাশিত হয়নি।</p>
            @else
                <ul class="mt-4 space-y-3">
                    @foreach($publishedQuestions as $qa)
                        <li class="rounded-xl bg-stone-50/80 p-4">
                            <p class="text-sm font-semibold text-emerald-950">প্রশ্ন: {{ $qa->question }}</p>
                            <p class="mt-1 text-sm leading-relaxed text-stone-700">উত্তর: {{ $qa->answer }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
            @auth
                @unless($isOwnerSide)
                <form method="POST" action="{{ route('questions.store', $speaker->slug) }}" class="mt-4 rounded-xl border border-line p-4">
                    @csrf
                    <label for="question" class="text-sm font-semibold">বক্তাকে প্রশ্ন করুন</label>
                    <textarea id="question" name="question" rows="2" required class="mt-1 w-full rounded-md border border-line px-3 py-2" placeholder="আপনার প্রশ্ন লিখুন"></textarea>
                    <button type="submit" class="btn-primary btn-sm mt-2">প্রশ্ন পাঠান</button>
                    <p class="mt-1 text-xs text-stone-500">উত্তর পেলে বিজ্ঞপ্তি পাবেন; প্রকাশ হবে শুধু বক্তা অনুমতি দিলে।</p>
                </form>
                @endunless
            @else
                <p class="mt-3 text-sm text-stone-600">প্রশ্ন করতে <a href="{{ route('login') }}" class="font-medium text-emerald-800 underline">লগইন করুন</a>।</p>
            @endauth
        </section>

        @unless($isOwnerSide)
            <details class="rounded-2xl border border-line bg-white px-5 py-4 shadow-sm sm:px-6">
                <summary class="cursor-pointer text-sm font-medium text-stone-600 hover:text-emerald-900">এই প্রোফাইল নিয়ে সমস্যা?</summary>
                <p class="mt-3 text-sm leading-relaxed text-stone-600">প্রোফাইলটি ভুয়া মনে হলে, তথ্য ভুল থাকলে বা হয়রানির অভিযোগ থাকলে জানান — অ্যাডমিন যাচাই করে দেখবেন।</p>
                <form method="POST" action="{{ route('reports.store', $speaker->slug) }}" class="mt-3">
                    @csrf
                    @include('partials.honeypot')
                    <label for="reason" class="text-sm font-semibold">কারণ *</label>
                    <input id="reason" type="text" name="reason" required class="mt-1 w-full rounded-md border border-line px-3 py-2" placeholder="যেমন: এই নম্বরটি বক্তার নয়">
                    <label for="report-details" class="mt-3 block text-sm font-semibold">বিস্তারিত</label>
                    <textarea id="report-details" name="details" rows="2" class="mt-1 w-full rounded-md border border-line px-3 py-2"></textarea>
                    <button type="submit" class="btn-outline btn-sm mt-3">রিপোর্ট করুন</button>
                    <p class="mt-1 text-xs text-stone-500">লগইন ছাড়াও রিপোর্ট করা যায়।</p>
                </form>
            </details>
        @endunless
    </div>

    {{-- Booking sidebar (sticky on desktop) --}}
    <aside class="min-w-0 lg:sticky lg:top-24" id="booking-form">
        <section class="scroll-mt-24 rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-center gap-2">
                <span class="h-5 w-1 shrink-0 rounded bg-gold" aria-hidden="true"></span>
                <h2 class="text-lg font-bold text-emerald-950">বুকিং অনুরোধ</h2>
            </div>
            @auth
                @if($isOwnerSide)
                    <p class="mt-3 leading-relaxed text-stone-600">এটি আপনার নিজের প্রোফাইল — নিজের প্রোফাইলে বুকিং, অপেক্ষমাণ তালিকা বা প্রশ্ন করা যায় না।</p>
                    <a href="{{ route('speaker.dashboard') }}" class="btn-outline mt-3 inline-block">আমার ড্যাশবোর্ড</a>
                @else
                    <form method="POST" action="{{ route('bookings.store', $speaker->slug) }}" class="mt-4">
                        @csrf
                        <div class="space-y-3">
                            <div>
                                <label for="date" class="text-sm font-semibold">তারিখ *</label>
                                <input id="date" type="date" name="date" required min="{{ today()->toDateString() }}" max="{{ today()->addMonths(24)->toDateString() }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
                                <p class="mt-1 text-xs text-stone-500">ফাঁকা দিন বাছুন। অনুরোধ পাঠালে তারিখটি ৭২ ঘণ্টা ধরে রাখা হবে।</p>
                            </div>
                            <div>
                                <label for="event_type" class="text-sm font-semibold">অনুষ্ঠানের ধরন</label>
                                <select id="event_type" name="event_type" class="mt-1 w-full rounded-md border border-line px-3 py-2">
                                    <option value="">বেছে নিন</option>
                                    <option>মাহফিল</option>
                                    <option>সেমিনার</option>
                                    <option>অনলাইন আলোচনা</option>
                                    <option>অন্যান্য</option>
                                </select>
                            </div>
                            <div>
                                <label for="district" class="text-sm font-semibold">জেলা</label>
                                <input id="district" type="text" name="district" class="mt-1 w-full rounded-md border border-line px-3 py-2" placeholder="যেমন: ময়মনসিংহ">
                            </div>
                            <div>
                                <label for="venue" class="text-sm font-semibold">স্থান</label>
                                <input id="venue" type="text" name="venue" class="mt-1 w-full rounded-md border border-line px-3 py-2">
                            </div>
                            <div>
                                <label for="details" class="text-sm font-semibold">বিবরণ</label>
                                <textarea id="details" name="details" rows="3" class="mt-1 w-full rounded-md border border-line px-3 py-2"></textarea>
                            </div>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                                <div>
                                    <label for="contact_phone" class="text-sm font-semibold">ফোন</label>
                                    <input id="contact_phone" type="text" name="contact_phone" value="{{ auth()->user()->phone }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
                                </div>
                                <div>
                                    <label for="contact_email" class="text-sm font-semibold">ইমেইল</label>
                                    <input id="contact_email" type="email" name="contact_email" value="{{ auth()->user()->email }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
                                </div>
                            </div>
                            <p class="text-xs text-stone-500">আপনার ফোন ও ইমেইল শুধু বক্তা ও অ্যাডমিন দেখবেন — প্রকাশ্যে নয়।</p>
                            <button type="submit" class="btn-primary w-full py-3">বুকিং অনুরোধ পাঠান</button>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('bookings.waitlist', $speaker->slug) }}" class="mt-5 border-t border-line pt-4">
                        @csrf
                        <p class="text-sm font-semibold text-emerald-950">পছন্দের তারিখ বুকড থাকলে</p>
                        <p class="mt-0.5 text-xs leading-relaxed text-stone-500">অপেক্ষমাণ তালিকায় নাম রাখুন — কেউ বাতিল করলে আগে জানানো হবে।</p>
                        <div class="mt-2 flex gap-2">
                            <input type="date" name="date" required min="{{ today()->toDateString() }}" class="min-w-0 flex-1 rounded-md border border-line px-3 py-2">
                            <button type="submit" class="btn-outline shrink-0">অপেক্ষায় থাকুন</button>
                        </div>
                    </form>
                @endif
            @else
                <p class="mt-3 leading-relaxed text-stone-600">বুকিং অনুরোধ পাঠাতে লগইন করুন — বেনামি অনুরোধ নেওয়া হয় না, যাতে হয়রানি বন্ধ থাকে।</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('login') }}" class="btn-primary">লগইন করুন</a>
                    <a href="{{ route('register') }}" class="btn-outline">নিবন্ধন করুন</a>
                </div>
            @endauth
        </section>
    </aside>
</div>

@unless($isOwnerSide)
    {{-- Mobile booking CTA stays reachable while scrolling --}}
    <div class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white/95 px-4 py-3 backdrop-blur lg:hidden">
        <a href="#booking-form" class="btn-primary block w-full py-3 text-center">বুকিং অনুরোধ করুন</a>
    </div>
    <div class="h-16 lg:hidden" aria-hidden="true"></div>
@endunless
@endsection

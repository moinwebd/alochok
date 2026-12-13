@extends('layouts.app')

@section('title', __('ui.seo.site_title'))
@section('canonical', route('home'))
@section('content')
{{-- Hero — editorial split: copy + search left, verification
     ledger panel right. All copy and the search form (name + date
     → speakers.index) are the existing ones, restyled. --}}
<section class="pb-12 pt-6 sm:pt-10">
    <div class="grid items-center gap-10 lg:grid-cols-12">
        <div class="lg:col-span-7">
            <p class="eyebrow">01 // যাচাই করা বক্তা · বাংলাদেশ</p>
            <h1 class="mt-4 max-w-2xl text-4xl font-bold leading-[1.25] text-emerald-950 sm:text-5xl sm:leading-[1.22]">আসল মানুষটাকে<br>খুঁজে পাওয়ার <span class="underline decoration-amber-400 decoration-[0.09em] underline-offset-[0.22em]">বিশ্বাসযোগ্য</span> ঠিকানা</h1>
            <p class="mt-5 max-w-xl text-lg leading-relaxed text-stone-600">
                ভুয়া ফেসবুক পেজ আর ভুয়া নম্বরের ভিড়ে আসল বক্তাকে চেনা কঠিন। আলোচকে প্রতিটি প্রোফাইল হাতে যাচাই করা হয় — পরিচয়, যোগ্যতা, ডেমো ভিডিও আর আগামী ২ বছরের শিডিউল এক জায়গায়।
            </p>
            <form method="GET" action="{{ route('speakers.index') }}" class="search-card mt-7 max-w-2xl" role="search">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
                    <div class="min-w-0 flex-1">
                        <label class="mb-1 block px-1 text-xs font-bold tracking-wide text-stone-500" for="home-q">বক্তার নাম</label>
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                            <input id="home-q" type="search" name="q" placeholder="বক্তার নাম লিখুন — বাংলা বা ইংরেজিতে" class="search-field pl-11">
                        </div>
                    </div>
                    <div class="sm:w-44">
                        <label class="mb-1 block px-1 text-xs font-bold tracking-wide text-stone-500" for="home-date">তারিখ</label>
                        <input id="home-date" type="date" name="date" class="search-field">
                    </div>
                    <button type="submit" class="btn-primary min-h-12 px-6">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                        {{ __('ui.common.search') }}
                    </button>
                </div>
            </form>
        </div>
        <div class="lg:col-span-5">
            <div class="hero-panel p-6 sm:p-8" data-reveal>
                <p class="relative text-xs font-bold tracking-[0.14em] text-amber-300 uppercase">যাচাইয়ে যা দেখা হয়</p>
                <p class="relative mt-2 text-xl font-bold leading-snug">প্রতিটি প্রোফাইল হাতে যাচাই করা হয়</p>
                <div class="relative mt-4">
                    @foreach([
                        ['পরিচয় ও সনদ', 'জাতীয় পরিচয়পত্র ও ডিগ্রির সনদ দেখে'],
                        ['ভিডিও কলে কথা', 'সরাসরি বক্তার সঙ্গে যাচাই'],
                        ['প্রতিষ্ঠান ও রেফারেন্স', 'কর্মস্থল থেকে খোঁজ নিয়ে'],
                        ['অফিসিয়াল পেজ', 'ফেসবুক/ইউটিউবের আসল পেজ মিলিয়ে'],
                    ] as [$checkTitle, $checkDesc])
                        <div class="hero-check">
                            <span class="hero-check-icon">
                                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-7 7a1 1 0 0 1-1.4 0l-3-3a1 1 0 1 1 1.4-1.4L9 11.6l6.3-6.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                            </span>
                            <p class="leading-snug">
                                <span class="font-bold">{{ $checkTitle }}</span>
                                <span class="block text-sm text-emerald-100/75">{{ $checkDesc }}</span>
                            </p>
                        </div>
                    @endforeach
                </div>
                <a href="{{ route('how_verification_works') }}" class="relative mt-5 inline-flex min-h-11 items-center gap-1.5 font-bold text-amber-300 transition hover:text-amber-200">
                    যাচাই কীভাবে হয়, বিস্তারিত দেখুন
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            </div>
        </div>
    </div>
    <div class="stat-band mt-10" data-reveal>
        <div class="px-4 text-center">
            <span class="stat-band-tick" aria-hidden="true"></span>
            <p class="stat-band-num">{{ $count }}</p>
            <p class="stat-band-label">যাচাইকৃত বক্তা</p>
        </div>
        <div class="px-4 text-center">
            <span class="stat-band-tick" aria-hidden="true"></span>
            <p class="stat-band-num">৬৪</p>
            <p class="stat-band-label">জেলা</p>
        </div>
        <div class="px-4 text-center">
            <span class="stat-band-tick" aria-hidden="true"></span>
            <p class="stat-band-num">২৪ মাস</p>
            <p class="stat-band-label">আগাম শিডিউল ও রিমাইন্ডার</p>
        </div>
    </div>
</section>

@if($featured->isNotEmpty())
<section class="border-t border-line py-12">
    <div class="section-head">
        <h2 class="flex items-center gap-3 text-2xl font-bold text-emerald-950 sm:text-3xl">
            <span class="h-[3px] w-8 rounded-full bg-amber-400" aria-hidden="true"></span>
            যাচাইকৃত বক্তারা
        </h2>
        <a href="{{ route('speakers.index') }}" class="section-more">
            সবাইকে দেখুন
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>
    </div>
    <div class="mt-6 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
        @foreach($featured as $speaker)
            @include('partials.speaker-card', ['speaker' => $speaker, 'delay' => $loop->index * 70])
        @endforeach
    </div>
</section>
@endif

@if($latestPosts->isNotEmpty())
<section class="border-t border-line py-12">
    <div class="section-head">
        <h2 class="flex items-center gap-3 text-2xl font-bold text-emerald-950 sm:text-3xl">
            <span class="h-[3px] w-8 rounded-full bg-amber-400" aria-hidden="true"></span>
            ব্লগ থেকে
        </h2>
        <a href="{{ route('blog.index') }}" class="section-more">
            সব লেখা দেখুন
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>
    </div>
    <div class="mt-6 grid gap-5 md:grid-cols-3">
        @foreach($latestPosts as $post)
            <article class="card card-hover p-6" data-reveal data-reveal-delay="{{ $loop->index * 70 }}">
                @if($post->is_sample)<span class="badge-soft">নমুনা লেখা</span>@endif
                <h3 class="mt-2 text-lg font-bold leading-snug text-emerald-950"><a href="{{ route('blog.show', $post->slug) }}" class="transition hover:text-emerald-700">{{ $post->displayTitle() }}</a></h3>
                @if($post->displayExcerpt())<p class="mt-1.5 text-sm leading-relaxed text-stone-600">{{ $post->displayExcerpt() }}</p>@endif
            </article>
        @endforeach
    </div>
</section>
@endif

@include('partials.ad-slot', ['slot' => 'home-bottom'])

<section class="border-t border-line py-12" data-reveal>
    <p class="eyebrow">02 // বিষয় ধরে খুঁজুন</p>
    <h2 class="mt-2 text-2xl font-bold text-emerald-950 sm:text-3xl">কোন বিষয়ে আলোচনা শুনতে চান?</h2>
    <div class="mt-5 flex flex-wrap gap-2.5">
        @foreach($topics as $key => $label)
            <a href="{{ route('speakers.index', ['topic' => $key]) }}" class="chip">{{ $label }}</a>
        @endforeach
    </div>
</section>

<section class="border-t border-line py-12">
    <p class="eyebrow">03 // কীভাবে কাজ করে</p>
    <div class="mt-6 grid gap-8 md:grid-cols-3">
        <div class="step" data-reveal>
            <p class="step-num">01</p>
            <h3 class="mt-2 text-lg font-bold text-emerald-950">যাচাই করা প্রোফাইল দেখুন</h3>
            <p class="mt-1.5 text-[15px] leading-relaxed text-stone-600">পরিচয়, ডিগ্রি আর অফিসিয়াল পেজ মিলিয়ে যাচাই করা হয়েছে কি না — ব্যাজ আর যাচাইয়ের তারিখ প্রোফাইলেই লেখা থাকে।</p>
        </div>
        <div class="step" data-reveal data-reveal-delay="90">
            <p class="step-num">02</p>
            <h3 class="mt-2 text-lg font-bold text-emerald-950">ক্যালেন্ডারে ফাঁকা দিন বাছুন</h3>
            <p class="mt-1.5 text-[15px] leading-relaxed text-stone-600">আগামী ২৪ মাসের ক্যালেন্ডারে কোন দিন ফাঁকা, তা রঙেই বোঝা যায়। অনুরোধ পাঠালে তারিখটি ৭২ ঘণ্টা ধরে রাখা হয়।</p>
        </div>
        <div class="step" data-reveal data-reveal-delay="180">
            <p class="step-num">03</p>
            <h3 class="mt-2 text-lg font-bold text-emerald-950">নিরাপদে বুক করুন</h3>
            <p class="mt-1.5 text-[15px] leading-relaxed text-stone-600">বুকিং নিশ্চিত হলে দুই পক্ষই রিমাইন্ডার পাবেন — ৩০ দিন, ৭ দিন, ১ দিন আগে আর অনুষ্ঠানের সকালে।</p>
        </div>
    </div>
    <div class="cta-band mt-12" data-reveal>
        <div class="relative max-w-2xl">
            <p class="text-xl font-bold leading-snug text-emerald-950 sm:text-2xl">আপনি কি বক্তা? ভুয়া পেজের বিরুদ্ধে আপনার পরিচয় প্রমাণ করুন।</p>
            <p class="mt-2 leading-relaxed text-stone-600">আবেদন করুন — পরিচয় ও যোগ্যতা যাচাই করে আপনার ভেরিফায়েড প্রোফাইল প্রকাশ করা হবে। প্রথম দলের জন্য প্রোফাইল ফ্রি।</p>
            <a href="{{ route('applications.create') }}" class="btn-primary mt-5">{{ __('ui.nav.apply') }}</a>
        </div>
    </div>
</section>
@endsection

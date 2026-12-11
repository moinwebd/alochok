@extends('layouts.app')

@section('title', __('ui.seo.site_title'))
@section('content')
<section class="border-b-2 border-gold pb-10 pt-4">
    <p class="font-english text-xs font-bold tracking-[0.25em] text-gold">01 // যাচাই করা বক্তা · বাংলাদেশ</p>
    <h1 class="mt-3 max-w-3xl text-4xl font-bold leading-tight text-emerald-950 sm:text-5xl">আসল মানুষটাকে<br>খুঁজে পাওয়ার বিশ্বাসযোগ্য ঠিকানা</h1>
    <p class="mt-4 max-w-2xl text-lg leading-relaxed text-stone-600">
        ভুয়া ফেসবুক পেজ আর ভুয়া নম্বরের ভিড়ে আসল বক্তাকে চেনা কঠিন। আলোচকে প্রতিটি প্রোফাইল হাতে যাচাই করা হয় — পরিচয়, যোগ্যতা, ডেমো ভিডিও আর আগামী ২ বছরের শিডিউল এক জায়গায়।
    </p>
    <form method="GET" action="{{ route('speakers.index') }}" class="mt-6 flex max-w-2xl flex-col gap-2 sm:flex-row" role="search">
        <label class="sr-only" for="home-q">বক্তার নাম দিয়ে খুঁজুন</label>
        <input id="home-q" type="search" name="q" placeholder="বক্তার নাম লিখুন — বাংলা বা ইংরেজিতে" class="min-w-0 flex-1 rounded-md border border-line bg-white px-4 py-3">
        <label class="sr-only" for="home-date">তারিখ</label>
        <input id="home-date" type="date" name="date" class="rounded-md border border-line bg-white px-4 py-3">
        <button type="submit" class="btn-primary px-6 py-3">{{ __('ui.common.search') }}</button>
    </form>
    <div class="mt-8 flex flex-wrap gap-8">
        <div><p class="text-3xl font-bold text-emerald-900">{{ $count }}</p><p class="text-sm text-stone-600">যাচাইকৃত বক্তা</p></div>
        <div><p class="text-3xl font-bold text-emerald-900">৬৪</p><p class="text-sm text-stone-600">জেলা</p></div>
        <div><p class="text-3xl font-bold text-emerald-900">২৪ মাস</p><p class="text-sm text-stone-600">আগাম শিডিউল ও রিমাইন্ডার</p></div>
    </div>
</section>

@if($featured->isNotEmpty())
<section class="py-10" data-reveal>
    <div class="flex items-baseline justify-between gap-4">
        <h2 class="text-2xl font-bold text-emerald-950">যাচাইকৃত বক্তারা</h2>
        <a href="{{ route('speakers.index') }}" class="text-sm font-semibold text-emerald-800 hover:underline">সবাইকে দেখুন →</a>
    </div>
    <div class="mt-5 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        @foreach($featured as $speaker)
            @include('partials.speaker-card', ['speaker' => $speaker])
        @endforeach
    </div>
</section>
@endif

@if($latestPosts->isNotEmpty())
<section class="border-t border-line py-10" data-reveal>
    <div class="flex items-baseline justify-between gap-4">
        <h2 class="text-2xl font-bold text-emerald-950">ব্লগ থেকে</h2>
        <a href="{{ route('blog.index') }}" class="text-sm font-semibold text-emerald-800 hover:underline">সব লেখা দেখুন →</a>
    </div>
    <div class="mt-5 grid gap-4 md:grid-cols-3">
        @foreach($latestPosts as $post)
            <article class="rounded-lg border border-line bg-white p-5">
                @if($post->is_sample)<span class="badge-soft">নমুনা লেখা</span>@endif
                <h3 class="mt-2 font-bold text-emerald-950"><a href="{{ route('blog.show', $post->slug) }}" class="hover:underline">{{ $post->displayTitle() }}</a></h3>
                @if($post->displayExcerpt())<p class="mt-1 text-sm text-stone-600">{{ $post->displayExcerpt() }}</p>@endif
            </article>
        @endforeach
    </div>
</section>
@endif

@include('partials.ad-slot', ['slot' => 'home-bottom'])

<section class="border-t border-line py-10" data-reveal>
    <h2 class="mt-2 text-2xl font-bold text-emerald-950">কোন বিষয়ে আলোচনা শুনতে চান?</h2>
    <div class="mt-4 flex flex-wrap gap-2">
        @foreach($topics as $key => $label)
            <a href="{{ route('speakers.index', ['topic' => $key]) }}" class="rounded-full border border-line bg-white px-4 py-2 text-sm hover:border-emerald-700 hover:text-emerald-900">{{ $label }}</a>
        @endforeach
    </div>
</section>

<section class="border-t border-line py-10" data-reveal>
    <p class="font-english text-xs font-bold tracking-[0.25em] text-gold">03 // কীভাবে কাজ করে</p>
    <div class="mt-4 grid gap-6 md:grid-cols-3">
        <div>
            <p class="font-english text-3xl font-bold text-gold">01</p>
            <h3 class="mt-1 font-semibold">যাচাই করা প্রোফাইল দেখুন</h3>
            <p class="mt-1 text-sm leading-relaxed text-stone-600">পরিচয়, ডিগ্রি আর অফিসিয়াল পেজ মিলিয়ে যাচাই করা হয়েছে কি না — ব্যাজ আর যাচাইয়ের তারিখ প্রোফাইলেই লেখা থাকে।</p>
        </div>
        <div>
            <p class="font-english text-3xl font-bold text-gold">02</p>
            <h3 class="mt-1 font-semibold">ক্যালেন্ডারে ফাঁকা দিন বাছুন</h3>
            <p class="mt-1 text-sm leading-relaxed text-stone-600">আগামী ২৪ মাসের ক্যালেন্ডারে কোন দিন ফাঁকা, তা রঙেই বোঝা যায়। অনুরোধ পাঠালে তারিখটি ৭২ ঘণ্টা ধরে রাখা হয়।</p>
        </div>
        <div>
            <p class="font-english text-3xl font-bold text-gold">03</p>
            <h3 class="mt-1 font-semibold">নিরাপদে বুক করুন</h3>
            <p class="mt-1 text-sm leading-relaxed text-stone-600">বুকিং নিশ্চিত হলে দুই পক্ষই রিমাইন্ডার পাবেন — ৩০ দিন, ৭ দিন, ১ দিন আগে আর অনুষ্ঠানের সকালে।</p>
        </div>
    </div>
    <div class="mt-8 rounded-lg border border-emerald-200 bg-emerald-50 p-5">
        <p class="font-semibold text-emerald-900">আপনি কি বক্তা? ভুয়া পেজের বিরুদ্ধে আপনার পরিচয় প্রমাণ করুন।</p>
        <p class="mt-1 text-sm text-stone-600">আবেদন করুন — পরিচয় ও যোগ্যতা যাচাই করে আপনার ভেরিফায়েড প্রোফাইল প্রকাশ করা হবে। প্রথম দলের জন্য প্রোফাইল ফ্রি।</p>
        <a href="{{ route('applications.create') }}" class="btn-primary mt-3 inline-block">{{ __('ui.nav.apply') }}</a>
    </div>
</section>
@endsection

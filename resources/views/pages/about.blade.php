@extends('layouts.app')

@section('title', 'আমাদের সম্পর্কে | আলোচক')
@section('meta_description', 'আলোচক বাংলাদেশের বক্তা ও পরামর্শকদের যাচাইভিত্তিক ডিরেক্টরি — ভুয়া পেজ ও ভুয়া নম্বরের ভিড়ে আসল মানুষটাকে খুঁজে পাওয়ার বিশ্বাসযোগ্য ঠিকানা। পরিচয় যাচাই, ডেমো আর ২৪ মাসের শিডিউল এক জায়গায়।')
@section('canonical', route('about'))
@section('content')
<div class="about-page">
    {{-- Hero --}}
    <section class="pb-10 pt-6 sm:pt-10">
        <div class="grid items-center gap-10 lg:grid-cols-12">
            <div class="lg:col-span-7">
                <p class="eyebrow">আমাদের সম্পর্কে</p>
                <h1 class="mt-4 max-w-2xl text-4xl font-bold leading-[1.25] text-emerald-950 sm:text-5xl sm:leading-[1.22]">ভুয়া পেজের ভিড়ে <span class="underline decoration-amber-400 decoration-[0.09em] underline-offset-[0.22em]">আসল মানুষটাকে</span> খুঁজে পাওয়া</h1>
                <p class="mt-5 max-w-xl text-lg leading-relaxed text-stone-600">
                    <strong class="text-emerald-950">আলোচক</strong> বাংলাদেশের বক্তা ও পরামর্শকদের একটি যাচাইভিত্তিক ডিরেক্টরি। ফেসবুকে ভুয়া পেজ, ভুয়া ফোন নম্বর আর অগ্রিম টাকা নিয়ে উধাও হওয়ার ঘটনা নিয়মিত ঘটে — মানুষ জানেন না কোন নম্বরটা আসল। আলোচক সেই সমস্যার সমাধান: প্রতিটি প্রোফাইলের পরিচয়, যোগ্যতা আর যোগাযোগের মাধ্যম হাতে যাচাই করা হয়।
                </p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ route('speakers.index') }}" class="btn-primary px-6">বক্তাদের তালিকা দেখুন</a>
                    <a href="{{ route('how_verification_works') }}" class="btn-outline px-6">যাচাই কীভাবে হয়</a>
                </div>
            </div>
            <div class="lg:col-span-5">
                <div class="about-motif rounded-[18px] p-6 ring-1 ring-line sm:p-8" data-reveal>
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-amber-800">এক নজরে আলোচক</p>
                    <dl class="mt-5 grid grid-cols-2 gap-x-6 gap-y-6">
                        <div>
                            <dt class="sr-only">বিভাগ</dt>
                            <dd class="about-stat-num text-4xl font-bold">৮</dd>
                            <dd class="mt-1 text-sm font-semibold text-stone-600">বিভাগ জুড়ে খোঁজা যায়</dd>
                        </div>
                        <div>
                            <dt class="sr-only">জেলা</dt>
                            <dd class="about-stat-num text-4xl font-bold">৬৪</dd>
                            <dd class="mt-1 text-sm font-semibold text-stone-600">জেলার বক্তা খুঁজুন</dd>
                        </div>
                        <div>
                            <dt class="sr-only">ক্যালেন্ডার</dt>
                            <dd class="about-stat-num text-4xl font-bold">২৪ <span class="text-xl">মাস</span></dd>
                            <dd class="mt-1 text-sm font-semibold text-stone-600">আগাম শিডিউল ও বুকিং</dd>
                        </div>
                        <div>
                            <dt class="sr-only">যাচাইয়ের ধাপ</dt>
                            <dd class="about-stat-num text-4xl font-bold">৪ <span class="text-xl">ধাপ</span></dd>
                            <dd class="mt-1 text-sm font-semibold text-stone-600">প্রতিটি প্রোফাইল যাচাইয়ে</dd>
                        </div>
                    </dl>
                    <p class="mt-6 border-t border-emerald-800/10 pt-4 text-sm leading-relaxed text-stone-600">
                        যাচাই হয়নি এমন তথ্য খালি রাখা হয়, বানানো হয় না — সীমাটা প্রতিটি প্রোফাইলে সৎভাবে লেখা থাকে।
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- The problem --}}
    <section class="border-t border-line py-12">
        <div class="grid gap-8 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <p class="eyebrow">সমস্যাটা কোথায়</p>
                <h2 class="about-h2 mt-3 text-2xl font-bold sm:text-3xl">আসল নম্বরটা কোনটা, কেউ জানে না</h2>
            </div>
            <div class="space-y-4 leading-relaxed text-stone-700 lg:col-span-8">
                <p>জনপ্রিয় বক্তার নামে ডজন ডজন ফেসবুক পেজ থাকে। কোনটা আসল, কোন নম্বরে ফোন করলে আসল মানুষটাকে পাওয়া যাবে — আয়োজকের জানার উপায় থাকে না। এই সুযোগেই প্রতারণা হয়: ভুয়া নম্বর থেকে অগ্রিম টাকা নিয়ে উধাও, কিংবা অনুষ্ঠানের দিনে বক্তা নেই।</p>
                <p>অন্যদিকে অনেক বক্তার শিডিউল দুই বছর পর্যন্ত আগাম বুক করা থাকে। কোন তারিখ ফাঁকা, তা জানতে একের পর এক ফোন করতে হয়। আলোচক দুটো সমস্যারই সমাধান এক জায়গায় এনেছে — যাচাই করা পরিচয়, আর ২৪ মাসের প্রকাশ্য ক্যালেন্ডার।</p>
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section class="border-t border-line py-12">
        <div class="section-head">
            <div>
                <p class="eyebrow">কীভাবে কাজ করে</p>
                <h2 class="section-title mt-2">খুঁজুন, যাচাই দেখুন, বুক করুন</h2>
            </div>
            <a href="{{ route('speakers.free_on_date') }}" class="section-more">
                এই দিনে কে ফাঁকা, দেখুন
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
        </div>
        <div class="mt-8 grid gap-4 md:grid-cols-3">
            @foreach([
                ['০১', 'বক্তা খুঁজুন', 'নাম, বিষয়, জেলা, ফি কিংবা নির্দিষ্ট তারিখ ধরে ছাঁকুন। কোন তারিখে কে ফাঁকা, ক্যালেন্ডারেই দেখা যায় — ফোন করে জানতে হয় না।'],
                ['০২', 'যাচাই দেখে নিন', 'প্রতিটি প্রোফাইলে লেখা থাকে কী কী যাচাই হয়েছে — পরিচয়, ডিগ্রি, প্রতিষ্ঠান, অফিসিয়াল পেজ। ডেমো ভিডিও শুনে সিদ্ধান্ত নিন।'],
                ['০৩', 'নিশ্চিন্তে বুক করুন', 'বুকিং অনুরোধ পাঠালে তারিখ ৭২ ঘণ্টা ধরে রাখা হয়। বক্তা নিশ্চিত করলেই যোগাযোগের নম্বর মেলে — তার আগে টাকা পাঠানোর ঝুঁকি নেই।'],
            ] as [$num, $stepTitle, $stepBody])
                <article class="card card-hover p-6" data-reveal>
                    <p class="text-3xl font-bold text-amber-500">{{ $num }}</p>
                    <h3 class="mt-3 text-lg font-bold text-emerald-950">{{ $stepTitle }}</h3>
                    <p class="mt-2 leading-relaxed text-stone-600">{{ $stepBody }}</p>
                </article>
            @endforeach
        </div>
    </section>

    {{-- Verification-first principle --}}
    <section class="border-t border-line py-12">
        <div class="grid gap-8 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <p class="eyebrow">আমাদের নীতি</p>
                <h2 class="about-h2 mt-3 text-2xl font-bold sm:text-3xl">যাচাই আগে, তালিকা পরে</h2>
                <p class="mt-4 leading-relaxed text-stone-600">আমরা কোনো ঘরানা বা মতের পক্ষ নিই না। তালিকায় ওঠার শর্ত শুধু পরিচয় ও যোগ্যতার যাচাই — মতামত নয়।</p>
                <a href="{{ route('how_verification_works') }}" class="section-more mt-2">
                    যাচাইয়ের ৪ ধাপ বিস্তারিত
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 lg:col-span-8">
                <article class="card p-6" data-reveal>
                    <h3 class="flex items-center gap-2.5 text-lg font-bold text-emerald-950">
                        <span class="hero-check-icon bg-emerald-100 text-emerald-800 ring-emerald-800/20">
                            <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-7 7a1 1 0 0 1-1.4 0l-3-3a1 1 0 1 1 1.4-1.4L9 11.6l6.3-6.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                        </span>
                        আমরা যা যাচাই করি
                    </h3>
                    <ul class="mt-4 space-y-2.5 leading-relaxed text-stone-700">
                        <li>পরিচয় — জাতীয় পরিচয়পত্র ও ভিডিও কলে সরাসরি কথা বলে</li>
                        <li>শিক্ষাগত যোগ্যতার কাগজ ও সনদ</li>
                        <li>প্রতিষ্ঠান বা রেফারেন্স থেকে খোঁজ নিয়ে</li>
                        <li>অফিসিয়াল ফেসবুক/ইউটিউব পেজ মিলিয়ে</li>
                    </ul>
                </article>
                <article class="card-flat p-6" data-reveal>
                    <h3 class="flex items-center gap-2.5 text-lg font-bold text-emerald-950">
                        <span class="hero-check-icon bg-amber-100 text-amber-800 ring-amber-400/50">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 8v5M12 16.5v.5"/><circle cx="12" cy="12" r="9"/></svg>
                        </span>
                        যা যাচাই করি না
                    </h3>
                    <ul class="mt-4 space-y-2.5 leading-relaxed text-stone-700">
                        <li>বক্তার বক্তব্যের সঠিকতা</li>
                        <li>ফতোয়া বা পরামর্শের মান</li>
                        <li>বক্তব্যের দায় বক্তার নিজের</li>
                        <li>যা যাচাই হয়নি, তা যাচাই হয়েছে বলে কখনো দাবি করা হয় না</li>
                    </ul>
                </article>
            </div>
        </div>
    </section>

    {{-- Who it serves --}}
    <section class="border-t border-line py-12">
        <p class="eyebrow">কাদের জন্য</p>
        <h2 class="section-title mt-2">আয়োজক ও বক্তা — দুই পক্ষেরই কাজ সহজ</h2>
        <div class="mt-8 grid gap-4 md:grid-cols-2">
            <article class="card card-hover p-6 sm:p-8" data-reveal>
                <h3 class="text-xl font-bold text-emerald-950">অনুষ্ঠানের আয়োজকদের জন্য</h3>
                <ul class="mt-4 space-y-2.5 leading-relaxed text-stone-700">
                    <li>আসল বক্তার যাচাই করা প্রোফাইল — ভুয়া পেজের ঝুঁকি ছাড়া</li>
                    <li>২৪ মাসের ক্যালেন্ডারে ফাঁকা তারিখ দেখে বুকিং অনুরোধ</li>
                    <li>বুকিং নিশ্চিত হলেই যোগাযোগের নম্বর — অগ্রিম প্রতারণা এড়ানো যায়</li>
                    <li>অনুষ্ঠানের আগে রিমাইন্ডার, যাতে তারিখ ভুলে যাওয়ার ভয় না থাকে</li>
                </ul>
                <a href="{{ route('speakers.index') }}" class="section-more mt-4">
                    বক্তা খুঁজুন
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            </article>
            <article class="card card-hover p-6 sm:p-8" data-reveal>
                <h3 class="text-xl font-bold text-emerald-950">বক্তাদের জন্য</h3>
                <ul class="mt-4 space-y-2.5 leading-relaxed text-stone-700">
                    <li>ভুয়া পেজের বিরুদ্ধে নিজের পরিচয়ের প্রমাণ এক জায়গায়</li>
                    <li>২ বছরের শিডিউল নিজে পরিচালনা — বুকড দিনে শুধু জেলা দেখা যায়, আয়োজকের নাম নয়</li>
                    <li>ব্যক্তিগত নম্বর গোপন থাকে, বুকিং নিশ্চিত হলেই আয়োজক পান</li>
                    <li>সহকারী দিয়েও প্রোফাইল ও ক্যালেন্ডার চালানো যায়</li>
                </ul>
                <a href="{{ auth()->check() ? route('applications.create') : route('register') }}" class="section-more mt-4">
                    আলোচক হিসেবে যোগ দিন
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            </article>
        </div>
    </section>

    {{-- Launch scope + values --}}
    <section class="border-t border-line py-12">
        <div class="grid gap-8 lg:grid-cols-12">
            <div class="lg:col-span-6">
                <p class="eyebrow">যাত্রার পরিধি</p>
                <h2 class="about-h2 mt-3 text-2xl font-bold">ছোট করে শুরু, সৎভাবে বাড়া</h2>
                <div class="mt-4 space-y-4 leading-relaxed text-stone-700">
                    <p>আলোচকের যাত্রা শুরু ২০–৩০ জন ইসলামিক বক্তা দিয়ে। তাড়াহুড়ো করে তালিকা বড় করার বদলে প্রতিটি প্রোফাইল হাতে যাচাই করে তোলা হয় — তাই সংখ্যার চেয়ে বিশ্বাসটাই আগে।</p>
                    <p>সারা দেশের ৮ বিভাগ ও ৬৪ জেলা ধরে বক্তা খোঁজা যায়। সাধারণ, ক্যারিয়ার ও ব্যবসায়িক পরামর্শকদের বিভাগ ধাপে ধাপে যোগ হবে — একই যাচাইয়ের নিয়মে।</p>
                </div>
            </div>
            <div class="lg:col-span-6">
                <p class="eyebrow">আমাদের মূল্যবোধ</p>
                <h2 class="about-h2 mt-3 text-2xl font-bold">যে নিয়মে আমরা চলি</h2>
                <ul class="mt-4 space-y-3 leading-relaxed text-stone-700">
                    <li class="flex gap-3">
                        <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-amber-400" aria-hidden="true"></span>
                        <span><strong class="text-emerald-950">বানানো তথ্য নয়।</strong> ডিগ্রি, ফি, শিডিউল — যা নিশ্চিত নয়, তা খালি থাকে।</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-amber-400" aria-hidden="true"></span>
                        <span><strong class="text-emerald-950">গোপনীয়তা সবার আগে।</strong> জাতীয় পরিচয়পত্র কখনো প্রকাশ হয় না; ব্যক্তিগত নম্বর বুকিং নিশ্চিত হওয়ার আগে দেখা যায় না।</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-amber-400" aria-hidden="true"></span>
                        <span><strong class="text-emerald-950">নিরপেক্ষতা।</strong> কোনো ঘরানা বা মতের পক্ষ নেওয়া হয় না — শর্ত শুধু পরিচয়ের যাচাই।</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-amber-400" aria-hidden="true"></span>
                        <span><strong class="text-emerald-950">ভুল হলে সংশোধন।</strong> কোনো প্রোফাইলে ভুল তথ্য মনে হলে রিপোর্ট করা যায় — যাচাই করে দেখা হয়।</span>
                    </li>
                </ul>
            </div>
        </div>
        <p class="mt-10 text-stone-600">
            আলোচক পরিচালনা করে <strong class="text-emerald-950">MoinWeb</strong>। কোনো প্রশ্ন বা পরামর্শ থাকলে
            <a href="{{ route('contact') }}" class="link">যোগাযোগ পেজ</a> থেকে লিখুন।
        </p>
    </section>

    {{-- Final CTA --}}
    <section class="pb-6">
        <div class="hero-panel p-6 sm:p-10" data-reveal>
            <div class="relative flex flex-wrap items-center justify-between gap-6">
                <div class="max-w-xl">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-amber-300">শুরু করুন</p>
                    <h2 class="mt-2 text-2xl font-bold leading-snug sm:text-3xl">আসল বক্তাকে খুঁজুন, নিশ্চিন্তে বুক করুন</h2>
                    <p class="mt-2 leading-relaxed text-emerald-100/80">যাচাই করা প্রোফাইল আর ২৪ মাসের ক্যালেন্ডার — অনুষ্ঠানের তারিখ মেলানো এখন সহজ।</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('speakers.index') }}" class="btn-gold px-6">বক্তাদের তালিকা দেখুন</a>
                    <a href="{{ auth()->check() ? route('applications.create') : route('register') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-5 py-2.5 text-[15px] font-semibold text-white ring-1 ring-white/40 transition duration-200 hover:bg-white/10">বক্তা হিসেবে যোগ দিন</a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

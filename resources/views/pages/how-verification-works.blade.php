@extends('layouts.app')

@section('title', 'যাচাই কীভাবে হয় | আলোচক')
@section('meta_description', 'আলোচকে বক্তার পরিচয় যাচাইয়ের ৪ ধাপ — আবেদন ও নথি, ভিডিও কলে পরিচয় মেলানো, প্রতিষ্ঠান ও রেফারেন্স, অফিসিয়াল পেজ মেলানো। যাচাইকৃত ব্যাজের অর্থ ও সীমা।')
@section('canonical', route('how_verification_works'))

@php
    $steps = [
        [
            'number' => '01',
            'title' => 'আবেদন ও নথি',
            'body' => 'আবেদন ফরমের সঙ্গে এনআইডি / পরিচয়পত্রের ছবি দেওয়া বাধ্যতামূলক — এনআইডি ছাড়া আবেদন জমাই হয় না। সার্টিফিকেটের ছবি ঐচ্ছিক। এগুলো শুধু যাচাইয়ের জন্য — শুধু অ্যাডমিন দেখেন, কখনো প্রকাশ করা হয় না।',
            'icon' => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>',
        ],
        [
            'number' => '02',
            'title' => 'ভিডিও কলে পরিচয় মেলানো',
            'body' => 'অ্যাডমিন ভিডিও কলে সরাসরি কথা বলে পরিচয় মেলান — আবেদনকারী আর জমা দেওয়া তথ্যের মানুষ এক কি না।',
            'icon' => '<path d="m16 10 6-3v10l-6-3"/><rect x="2" y="6" width="14" height="12" rx="2"/>',
        ],
        [
            'number' => '03',
            'title' => 'প্রতিষ্ঠান ও রেফারেন্স',
            'body' => 'ডিগ্রির প্রতিষ্ঠান বা দুজন রেফারেন্স থেকে তথ্য নিশ্চিত করা হয়। এটি আলাদা একটি ধাপ — শুধু আবেদনকারীর কথায় নির্ভর করা হয় না।',
            'icon' => '<path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M2 22h20"/><path d="M9 6h1M9 10h1M9 14h1M14 6h1M14 10h1M14 14h1"/>',
        ],
        [
            'number' => '04',
            'title' => 'অফিসিয়াল পেজ মেলানো',
            'body' => 'বক্তার অফিসিয়াল ফেসবুক/ইউটিউব পেজের সঙ্গে মেলানো হয় এবং সম্ভব হলে অফিসিয়াল পেজ থেকে আলোচক প্রোফাইলের লিংক দিতে অনুরোধ করা হয়। এটি সহায়ক প্রমাণ — একমাত্র যাচাই পদ্ধতি নয়।',
            'icon' => '<path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"/><path d="m9 12 2 2 4-4"/>',
        ],
    ];

    $documents = [
        'এনআইডি / জাতীয় পরিচয়পত্রের ছবি (বাধ্যতামূলক)',
        'প্রাসঙ্গিক শিক্ষাগত বা প্রশিক্ষণ সনদ (ঐচ্ছিক)',
        'সংশ্লিষ্ট প্রতিষ্ঠান বা রেফারেন্সের তথ্য',
        'অফিসিয়াল সোশ্যাল প্রোফাইল, যদি থাকে',
    ];

    $rules = [
        'বছরে একবার পুনঃযাচাই: পদবি, প্রতিষ্ঠান, যোগাযোগের মাধ্যম হালনাগাদ আছে কি না।',
        'একই নামে দ্বিতীয় আবেদন এলে অ্যাডমিন মিলিয়ে দেখেন কোনটি আসল।',
        'যা যাচাই হয়নি, তা যাচাই হয়েছে বলে দাবি করা হয় না।',
        'ভুয়া তথ্য প্রমাণিত হলে প্রোফাইল স্থায়ীভাবে বাতিল।',
        'যেকোনো দর্শক “রিপোর্ট করুন” বোতামে অভিযোগ জানাতে পারেন।',
    ];

    // Only the three statuses that exist in the real workflow
    // (pending / approved / rejected) are explained here.
    $statuses = [
        ['label' => 'অপেক্ষমাণ', 'class' => 'badge-pending', 'body' => 'আবেদন জমা হয়েছে এবং ৪ ধাপের যাচাই চলছে। এই অবস্থায় প্রোফাইল প্রকাশিত নয় এবং যাচাইকৃত ব্যাজ থাকে না।'],
        ['label' => 'অনুমোদিত', 'class' => 'badge-approved', 'body' => 'সব ধাপ পার হয়েছে। প্রোফাইল প্রকাশিত হয় এবং যাচাইকৃত ব্যাজ যুক্ত হয়।'],
        ['label' => 'বাতিল', 'class' => 'badge-rejected', 'body' => 'কোনো ধাপে তথ্য নিশ্চিত হয়নি। বাতিলের কারণ লিখিতভাবে জানানো হয়; কারণ ঠিক করে আবার আবেদন করা যায়।'],
    ];

    $faqs = [
        [
            'question' => 'যাচাইকৃত ব্যাজের অর্থ কী?',
            'answer' => 'ব্যাজ মানে বক্তার আবেদন ৪টি ধাপ পার হয়েছে — নথি পর্যালোচনা, ভিডিও কলে পরিচয় মেলানো, প্রতিষ্ঠান বা রেফারেন্স থেকে নিশ্চিত হওয়া এবং অফিসিয়াল পেজ মেলানো। এটি পরিচয় যাচাইয়ের নির্দেশক; বক্তার প্রতিটি বক্তব্য বা মতামতের অনুমোদন নয়।',
        ],
        [
            'question' => 'যাচাই করতে কত সময় লাগে?',
            'answer' => 'নির্দিষ্ট সময়ের প্রতিশ্রুতি দেওয়া হয় না। সময় নির্ভর করে নথি, ভিডিও কল এবং প্রতিষ্ঠান বা রেফারেন্সের সঙ্গে যোগাযোগ নিশ্চিত হওয়ার ওপর। সব ধাপ নিশ্চিত না হওয়া পর্যন্ত প্রোফাইল প্রকাশ করা হয় না। আবেদনের অবস্থা বক্তা ড্যাশবোর্ডে দেখা যায়।',
        ],
        [
            'question' => 'কী কী নথি প্রয়োজন?',
            'answer' => 'আবেদনের সঙ্গে এনআইডি / পরিচয়পত্রের ছবি দেওয়া বাধ্যতামূলক — এনআইডি ছাড়া আবেদন জমা হয় না এবং যাচাই অনুমোদনও হয় না। প্রাসঙ্গিক শিক্ষাগত বা প্রশিক্ষণ সনদের ছবি ঐচ্ছিক; প্রতিষ্ঠান বা রেফারেন্সের তথ্য এবং থাকলে অফিসিয়াল সোশ্যাল প্রোফাইলের লিংকও জমা দিতে বলা হয়। জমা দেওয়া ব্যক্তিগত নথি প্রকাশ্য প্রোফাইলে প্রদর্শন করা হয় না — এগুলো শুধু যাচাইয়ের জন্য।',
        ],
        [
            'question' => 'আবেদন বাতিল হলে কী হবে?',
            'answer' => 'বাতিলের কারণ লিখিতভাবে জানানো হয়। কারণটি ঠিক করে — যেমন সঠিক নথি বা হালনাগাদ প্রতিষ্ঠান ও রেফারেন্সের তথ্য দিয়ে — আবার আবেদন করা যায়। নতুন আবেদন আগের প্রোফাইলেই যুক্ত হয়, আলাদা প্রোফাইল তৈরি হয় না।',
        ],
        [
            'question' => 'পুনরায় যাচাই কেন করা হয়?',
            'answer' => 'পদবি, প্রতিষ্ঠান বা যোগাযোগের মাধ্যম সময়ের সঙ্গে বদলাতে পারে। তাই বছরে একবার পুনঃযাচাই করে দেখা হয় তথ্যগুলো হালনাগাদ আছে কি না।',
        ],
        [
            'question' => 'কোনো প্রোফাইলে ভুল তথ্য পেলে কী করব?',
            'answer' => 'সেই বক্তার প্রোফাইলে গিয়ে “রিপোর্ট করুন” বোতামে অভিযোগ জানান — লগইন ছাড়াও রিপোর্ট করা যায়। অভিযোগ অ্যাডমিন পর্যালোচনা করেন; ভুয়া তথ্য প্রমাণিত হলে প্রোফাইল স্থায়ীভাবে বাতিল করা হয়।',
        ],
        [
            'question' => 'যাচাইকৃত বক্তার প্রতিটি বক্তব্য কি আলোচক অনুমোদন করে?',
            'answer' => 'না। যাচাইকৃত ব্যাজ পরিচয় যাচাইয়ের নির্দেশক; এটি বক্তার প্রতিটি বক্তব্য, মতামত, আচরণ বা সেবার মানের নিশ্চয়তা বা অনুমোদন নয়।',
        ],
    ];
@endphp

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
{{-- Hero --}}
<header class="grid items-center gap-8 pt-2 sm:pt-5 lg:grid-cols-[1.15fr_0.85fr] lg:gap-12">
    <div data-reveal>
        <p class="eyebrow">যাচাই ও বিশ্বাস কেন্দ্র</p>
        <h1 class="mt-3 text-3xl font-bold leading-[1.3] text-emerald-950 sm:text-4xl sm:leading-[1.3]">বিশ্বাসযোগ্য পরিচয়ের জন্য আমাদের যাচাই প্রক্রিয়া।</h1>
        <p class="mt-4 max-w-2xl text-[15px] leading-relaxed text-stone-600 sm:text-base">আলোচকে প্রতিটি বক্তার আবেদন নির্দিষ্ট ধাপে পর্যালোচনা করা হয়। প্রয়োজনীয় তথ্য নিশ্চিত না হওয়া পর্যন্ত প্রোফাইল প্রকাশ করা হয় না।</p>
        <ol class="mt-6 flex flex-wrap items-center gap-2" aria-label="যাচাইয়ের ৪ ধাপ">
            @foreach($steps as $step)
                <li class="inline-flex items-center gap-2">
                    <span class="inline-flex min-h-11 items-center gap-2 rounded-full bg-white px-3.5 py-2 text-sm font-semibold text-emerald-950 ring-1 ring-line">
                        <span class="font-english text-xs font-bold tracking-wider text-amber-700">{{ $step['number'] }}</span>
                        {{ $step['title'] }}
                    </span>
                    @if(! $loop->last)
                        <svg class="h-4 w-4 shrink-0 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
    <div class="relative overflow-hidden rounded-3xl bg-emerald-800 px-6 py-10 text-center shadow-[0_24px_48px_rgba(18,61,53,0.22)] sm:px-10" data-reveal data-reveal-delay="120">
        <svg class="pointer-events-none absolute -right-10 -top-10 h-44 w-44 text-emerald-700/60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="0.7" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>
        <span class="relative inline-flex h-24 w-24 items-center justify-center rounded-full bg-emerald-100 text-emerald-800 ring-8 ring-emerald-700/50">
            <svg class="h-12 w-12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>
        </span>
        <p class="relative mt-5 text-lg font-bold leading-snug text-white">“ভেরিফায়েড” ব্যাজ মানে এই ৪টি ধাপ পার হয়েছে।</p>
        <p class="relative mx-auto mt-2 max-w-sm text-sm leading-relaxed text-emerald-100/85">কোনো ধাপে সন্দেহ থাকলে প্রোফাইল প্রকাশ হয় না — ব্যাজও দেওয়া হয় না।</p>
        <p class="relative mt-5 inline-flex items-center gap-2 rounded-full bg-emerald-100 px-3.5 py-1.5 text-sm font-bold text-emerald-800">
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.7-9.3a1 1 0 00-1.4-1.4L9 10.6 7.7 9.3a1 1 0 00-1.4 1.4l2 2a1 1 0 001.4 0l4-4z" clip-rule="evenodd"/></svg>
            যাচাইকৃত
        </p>
    </div>
</header>

{{-- Four steps: connected numbered timeline --}}
<section class="mt-14" aria-labelledby="verification-steps-title">
    <p class="eyebrow" data-reveal>ধাপে ধাপে যাচাই</p>
    <h2 id="verification-steps-title" class="mt-2 text-2xl font-bold leading-snug text-emerald-950 sm:text-3xl" data-reveal>চার ধাপে পরিচয় নিশ্চিত করা হয়</h2>
    <ol class="relative mt-8 grid gap-5 md:grid-cols-2">
        @foreach($steps as $step)
            <li class="card relative p-6 sm:p-7" data-reveal data-reveal-delay="{{ $loop->index * 90 }}">
                <div class="flex items-start justify-between gap-4">
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-800 ring-1 ring-emerald-800/15" aria-hidden="true">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $step['icon'] !!}</svg>
                    </span>
                    <span class="font-english text-4xl font-extrabold leading-none text-amber-400" aria-hidden="true">{{ $step['number'] }}</span>
                </div>
                <h3 class="mt-4 text-lg font-bold leading-snug text-emerald-950">{{ $step['title'] }}</h3>
                <p class="mt-1.5 leading-relaxed text-stone-600">{{ $step['body'] }}</p>
                @if(! $loop->last)
                    <span class="absolute -bottom-5 left-10 hidden h-5 w-px bg-emerald-800/25 md:block" aria-hidden="true"></span>
                @endif
            </li>
        @endforeach
    </ol>
</section>

{{-- Documents + application statuses --}}
<section class="mt-14 grid gap-5 lg:grid-cols-2" aria-label="প্রয়োজনীয় নথি ও আবেদনের অবস্থা">
    <div class="card p-6 sm:p-7" data-reveal>
        <p class="eyebrow">আবেদনের প্রস্তুতি</p>
        <h2 class="mt-2 text-xl font-bold leading-snug text-emerald-950 sm:text-2xl">যাচাইয়ের জন্য কী প্রয়োজন?</h2>
        <ul class="mt-5 space-y-3">
            @foreach($documents as $document)
                <li class="flex items-start gap-3 leading-relaxed text-stone-700">
                    <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-800" aria-hidden="true">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    </span>
                    <span>{{ $document }}</span>
                </li>
            @endforeach
        </ul>
        <p class="mt-5 flex items-start gap-2.5 rounded-xl bg-emerald-50 px-4 py-3 text-sm leading-relaxed text-emerald-900 ring-1 ring-emerald-800/10">
            <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <span>জমা দেওয়া ব্যক্তিগত নথি প্রকাশ্য প্রোফাইলে প্রদর্শন করা হয় না। এগুলো শুধু পরিচয় যাচাইয়ের জন্য, শুধু অ্যাডমিন দেখেন।</span>
        </p>
    </div>

    <div class="card p-6 sm:p-7" data-reveal data-reveal-delay="90">
        <p class="eyebrow">আবেদনের অবস্থা</p>
        <h2 class="mt-2 text-xl font-bold leading-snug text-emerald-950 sm:text-2xl">আবেদন কোন অবস্থায় থাকতে পারে?</h2>
        <ul class="mt-5 space-y-4">
            @foreach($statuses as $status)
                <li class="flex items-start gap-3">
                    <span class="{{ $status['class'] }} mt-0.5 shrink-0">{{ $status['label'] }}</span>
                    <p class="leading-relaxed text-stone-600">{{ $status['body'] }}</p>
                </li>
            @endforeach
        </ul>
        <p class="mt-5 text-sm leading-relaxed text-stone-500">নিজের আবেদনের অবস্থা বক্তা ড্যাশবোর্ডে দেখা যায়।</p>
    </div>
</section>

{{-- Additional rules --}}
<section class="mt-14" aria-labelledby="verification-rules-title">
    <div class="rounded-3xl bg-emerald-50 p-6 ring-1 ring-emerald-800/10 sm:p-8" data-reveal>
        <p class="eyebrow">নীতিমালা</p>
        <h2 id="verification-rules-title" class="mt-2 text-2xl font-bold leading-snug text-emerald-950">আরও নিয়ম</h2>
        <ul class="mt-6 grid gap-x-8 gap-y-4 md:grid-cols-2">
            @foreach($rules as $rule)
                <li class="flex items-start gap-3 leading-relaxed text-stone-700">
                    <svg class="mt-1 h-5 w-5 shrink-0 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>
                    <span>{{ $rule }}</span>
                </li>
            @endforeach
        </ul>
    </div>
</section>

{{-- What verification means --}}
<section class="mt-14" aria-labelledby="verification-meaning-title">
    <p class="eyebrow" data-reveal>ব্যাজের অর্থ</p>
    <h2 id="verification-meaning-title" class="mt-2 text-2xl font-bold leading-snug text-emerald-950 sm:text-3xl" data-reveal>যাচাই বলতে যা বোঝায়, আর যা বোঝায় না</h2>
    <div class="mt-8 grid gap-5 md:grid-cols-2">
        <div class="card p-6 sm:p-7" data-reveal>
            <h3 class="flex items-center gap-2.5 text-lg font-bold text-emerald-950">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                </span>
                আমরা যা যাচাই করি
            </h3>
            <ul class="mt-4 space-y-2.5 leading-relaxed text-stone-700">
                <li class="flex gap-2.5"><span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-amber-400" aria-hidden="true"></span>পরিচয়সংক্রান্ত তথ্য</li>
                <li class="flex gap-2.5"><span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-amber-400" aria-hidden="true"></span>জমা দেওয়া নথি</li>
                <li class="flex gap-2.5"><span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-amber-400" aria-hidden="true"></span>প্রতিষ্ঠান ও রেফারেন্স</li>
                <li class="flex gap-2.5"><span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-amber-400" aria-hidden="true"></span>প্রাসঙ্গিক অফিসিয়াল প্রোফাইল</li>
            </ul>
        </div>
        <div class="card p-6 sm:p-7" data-reveal data-reveal-delay="90">
            <h3 class="flex items-center gap-2.5 text-lg font-bold text-emerald-950">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-stone-100 text-stone-600" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </span>
                যা নিশ্চয়তা দিই না
            </h3>
            <ul class="mt-4 space-y-2.5 leading-relaxed text-stone-700">
                <li class="flex gap-2.5"><span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-stone-300" aria-hidden="true"></span>বক্তার প্রতিটি বক্তব্যের সত্যতা</li>
                <li class="flex gap-2.5"><span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-stone-300" aria-hidden="true"></span>ব্যক্তিগত মতামতের যথার্থতা</li>
                <li class="flex gap-2.5"><span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-stone-300" aria-hidden="true"></span>ভবিষ্যৎ আচরণ বা কার্যক্রম</li>
                <li class="flex gap-2.5"><span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-stone-300" aria-hidden="true"></span>কোনো নির্দিষ্ট অনুষ্ঠান বা সেবার মান</li>
            </ul>
        </div>
    </div>
    <p class="mt-5 rounded-xl border-l-4 border-amber-400 bg-white px-5 py-4 font-semibold leading-relaxed text-emerald-950 ring-1 ring-line" data-reveal>যাচাইকৃত ব্যাজ পরিচয় যাচাইয়ের নির্দেশক; এটি বক্তার প্রতিটি বক্তব্য বা মতামতের অনুমোদন নয়।</p>
</section>

{{-- Re-verification & reporting --}}
<section class="mt-14 grid gap-5 lg:grid-cols-2" aria-label="পুনঃযাচাই ও রিপোর্ট">
    <div class="card p-6 sm:p-7" data-reveal>
        <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-800 ring-1 ring-emerald-800/15" aria-hidden="true">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/></svg>
        </span>
        <h2 class="mt-4 text-xl font-bold leading-snug text-emerald-950">পুনঃযাচাই ও তথ্য হালনাগাদ</h2>
        <p class="mt-2 leading-relaxed text-stone-600">পদবি, প্রতিষ্ঠান বা যোগাযোগের মাধ্যম সময়ের সঙ্গে বদলাতে পারে — তাই বছরে একবার পুনঃযাচাই করা হয়। বক্তা হিসেবে এসব তথ্য বদলালে প্রোফাইল হালনাগাদ রাখুন, যাতে পুনঃযাচাইয়ের সময় তথ্য মিলে যায়।</p>
    </div>
    <div class="card p-6 sm:p-7" data-reveal data-reveal-delay="90">
        <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-100 text-amber-800 ring-1 ring-amber-700/20" aria-hidden="true">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" x2="4" y1="22" y2="15"/></svg>
        </span>
        <h2 class="mt-4 text-xl font-bold leading-snug text-emerald-950">ভুল তথ্য পেলে রিপোর্ট করুন</h2>
        <p class="mt-2 leading-relaxed text-stone-600">কোনো প্রোফাইলে ভুল বা সন্দেহজনক তথ্য দেখলে সেই বক্তার প্রোফাইলে গিয়ে “রিপোর্ট করুন” বোতামে অভিযোগ জানান — লগইন ছাড়াও রিপোর্ট করা যায়। অভিযোগ অ্যাডমিন পর্যালোচনা করেন; ভুয়া তথ্য প্রমাণিত হলে প্রোফাইল স্থায়ীভাবে বাতিল করা হয়।</p>
        <div class="mt-5 flex flex-wrap gap-2">
            <a href="{{ route('speakers.index') }}" class="btn-primary btn-sm">বক্তার প্রোফাইলে গিয়ে রিপোর্ট করুন</a>
            <a href="{{ route('contact') }}" class="btn-outline btn-sm">যোগাযোগ করুন</a>
        </div>
    </div>
</section>

{{-- FAQ --}}
<section class="mt-14 border-t border-line pt-10" aria-labelledby="verification-faq-title">
    <p class="eyebrow" data-reveal>সাধারণ জিজ্ঞাসা</p>
    <h2 id="verification-faq-title" class="mt-2 text-2xl font-bold leading-snug text-emerald-950 sm:text-3xl" data-reveal>যাচাই নিয়ে প্রশ্নোত্তর</h2>
    <div class="mt-6 space-y-3">
        @foreach($faqs as $faq)
            <details class="directory-faq" @if($loop->first) open @endif data-reveal data-reveal-delay="{{ $loop->index * 60 }}">
                <summary>
                    <span>{{ $faq['question'] }}</span>
                    <svg class="directory-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </summary>
                <p>{{ $faq['answer'] }}</p>
            </details>
        @endforeach
    </div>
</section>

{{-- Final CTA --}}
<section class="relative mt-14 overflow-hidden rounded-3xl bg-emerald-800 px-6 py-10 text-center shadow-[0_24px_48px_rgba(18,61,53,0.22)] sm:px-10 sm:py-12" data-reveal aria-labelledby="verification-cta-title">
    <svg class="pointer-events-none absolute -left-10 -top-10 h-44 w-44 text-emerald-700/60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="0.7" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>
    <h2 id="verification-cta-title" class="relative text-2xl font-bold leading-snug text-white sm:text-3xl">আপনার পরিচয় যাচাই করাতে চান?</h2>
    <p class="relative mx-auto mt-3 max-w-xl leading-relaxed text-emerald-100/85">আলোচকে বক্তা হিসেবে যুক্ত হতে আবেদন প্রক্রিয়া শুরু করুন।</p>
    <div class="relative mt-6 flex flex-wrap justify-center gap-3">
        @auth
            <a href="{{ route('applications.create') }}" class="btn-gold">যাচাইয়ের আবেদন করুন</a>
        @else
            <a href="{{ route('register') }}" class="btn-gold">যাচাইয়ের আবেদন করুন</a>
        @endauth
        <a href="{{ route('speakers.index') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-5 py-2.5 text-[15px] font-semibold text-white ring-1 ring-white/40 transition hover:bg-white/10">বক্তাদের তালিকা দেখুন</a>
    </div>
    @guest
        <p class="relative mt-4 text-sm text-emerald-100/70">আবেদনের জন্য প্রথমে বক্তা হিসেবে নিবন্ধন করতে হবে।</p>
    @endguest
</section>
@endsection

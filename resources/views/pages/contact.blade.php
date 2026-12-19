@extends('layouts.app')

@section('title', 'যোগাযোগ | আলোচক')
@section('meta_description', 'আলোচকের সঙ্গে যোগাযোগ — ভুয়া প্রোফাইল বা প্রতারণার অভিযোগ, যাচাই ও বুকিং সংক্রান্ত প্রশ্ন। ইমেইল, ফেসবুক পেজ অথবা যোগাযোগ ফরমে বার্তা পাঠান।')
@section('canonical', route('contact'))

@php
    $topics = [
        ['key' => 'fraud', 'title' => 'ভুয়া প্রোফাইল / প্রতারণার অভিযোগ', 'body' => 'কেউ বক্তার নামে ভুয়া পেজ চালালে বা টাকা চাইলে প্রমাণসহ জানান। নির্দিষ্ট প্রোফাইলের অভিযোগ সেই প্রোফাইলের “রিপোর্ট করুন” বোতামেও করা যায়।'],
        ['key' => 'verification', 'title' => 'যাচাই সংক্রান্ত', 'body' => 'আবেদন, নথি বা যাচাইয়ের অবস্থা নিয়ে প্রশ্ন।'],
        ['key' => 'booking', 'title' => 'বুকিং সংক্রান্ত', 'body' => 'তারিখ, ক্যালেন্ডার বা বুকিং প্রক্রিয়া নিয়ে সহায়তা।'],
        ['key' => 'technical', 'title' => 'প্রযুক্তিগত সমস্যা', 'body' => 'ওয়েবসাইটে কোনো পেজ বা ফিচার কাজ না করলে জানান।'],
        ['key' => 'other', 'title' => 'অন্যান্য', 'body' => 'পরামর্শ বা অন্য যেকোনো বিষয়।'],
    ];

    $quickLinks = [
        ['label' => 'যাচাই করা বক্তাদের তালিকা', 'url' => route('speakers.index')],
        ['label' => 'বক্তা হিসেবে আবেদন করুন', 'url' => route('applications.create')],
        ['label' => 'যাচাই কীভাবে হয়', 'url' => route('how_verification_works')],
        ['label' => 'ব্লগ', 'url' => route('blog.index')],
    ];
@endphp

@section('content')
{{-- Hero --}}
<header class="relative overflow-hidden rounded-3xl bg-emerald-800 px-6 py-10 shadow-[0_24px_48px_rgba(18,61,53,0.22)] sm:px-10 sm:py-12" data-reveal>
    <svg class="pointer-events-none absolute -right-12 -top-12 h-56 w-56 text-emerald-700/50" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="0.6" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
    <p class="eyebrow !text-amber-300">যোগাযোগ</p>
    <h1 class="relative mt-3 max-w-2xl text-3xl font-bold leading-[1.3] text-white sm:text-4xl sm:leading-[1.3]">প্রশ্ন, অভিযোগ বা পরামর্শ — আমাদের জানান।</h1>
    <p class="relative mt-4 max-w-2xl text-[15px] leading-relaxed text-emerald-100/90 sm:text-base">ভুয়া প্রোফাইল বা প্রতারণার অভিযোগ, যাচাই ও বুকিং সংক্রান্ত প্রশ্ন — নিচের ফরমে বার্তা পাঠান, অথবা ইমেইল ও ফেসবুক পেজে যোগাযোগ করুন। প্রতিটি বার্তা অ্যাডমিনের কাছে পৌঁছায়।</p>
</header>

{{-- Email + Facebook cards --}}
<section class="mt-6 grid gap-4 sm:grid-cols-2" aria-label="যোগাযোগের মাধ্যম">
    <div class="rounded-2xl border border-line bg-white p-6" data-reveal>
        <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
        </span>
        <h2 class="mt-4 text-lg font-bold text-emerald-950">ইমেইল</h2>
        <p class="mt-1 text-sm leading-relaxed text-stone-600">সাধারণ প্রশ্ন ও সহায়তার জন্য সাপোর্টে, প্রশাসনিক বিষয়ে অ্যাডমিনে লিখুন।</p>
        <ul class="mt-4 space-y-2">
            <li>
                <a href="mailto:support@alochok.com" class="font-english inline-flex min-h-11 items-center gap-2 rounded-lg bg-emerald-50 px-3 py-2 text-[15px] font-semibold text-emerald-800 ring-1 ring-emerald-100 transition duration-200 hover:bg-emerald-100">support@alochok.com</a>
            </li>
            <li>
                <a href="mailto:admin@alochok.com" class="font-english inline-flex min-h-11 items-center gap-2 rounded-lg bg-emerald-50 px-3 py-2 text-[15px] font-semibold text-emerald-800 ring-1 ring-emerald-100 transition duration-200 hover:bg-emerald-100">admin@alochok.com</a>
            </li>
        </ul>
    </div>

    <div class="rounded-2xl border border-line bg-white p-6" data-reveal data-reveal-delay="80">
        <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-amber-100 text-amber-800">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
        </span>
        <h2 class="mt-4 text-lg font-bold text-emerald-950">ফেসবুক পেজ</h2>
        <p class="mt-1 text-sm leading-relaxed text-stone-600">আলোচকের অফিসিয়াল ফেসবুক পেজ — ঘোষণা ও হালনাগাদ এখানেই পাবেন। একই নামের অন্য পেজ থেকে সাবধান থাকুন।</p>
        <p class="mt-4">
            <a href="https://www.facebook.com/alochok.bd" target="_blank" rel="noopener" class="font-english inline-flex min-h-11 items-center gap-2 rounded-lg bg-amber-100 px-3 py-2 text-[15px] font-semibold text-amber-900 ring-1 ring-amber-200 transition duration-200 hover:bg-amber-200">facebook.com/alochok.bd
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>
            </a>
        </p>
    </div>
</section>

{{-- Form + topics / quick links --}}
<section class="mt-10 grid items-start gap-8 lg:grid-cols-[1.15fr_0.85fr] lg:gap-12">
    <div data-reveal>
        <h2 class="section-title">বার্তা পাঠান</h2>
        <p class="mt-2 max-w-xl text-[15px] leading-relaxed text-stone-600">বিষয় নির্বাচন করে লিখুন — উত্তর আপনার ইমেইলে যাবে, তাই সঠিক ইমেইল দিন।</p>

        <form method="POST" action="{{ route('contact.store') }}" class="mt-5 rounded-2xl border border-line bg-white p-6">
            @csrf
            @include('partials.honeypot')
            <input type="hidden" name="form_started_at" value="{{ \App\Support\SpamGuard::timestampField() }}">
            <div class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name" class="text-sm font-semibold text-emerald-950">নাম *</label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name" class="mt-1.5 min-h-11 w-full rounded-lg border border-line px-3 py-2 transition duration-200 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                    </div>
                    <div>
                        <label for="email" class="text-sm font-semibold text-emerald-950">ইমেইল *</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="font-english mt-1.5 min-h-11 w-full rounded-lg border border-line px-3 py-2 transition duration-200 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                    </div>
                </div>
                <div>
                    <label for="subject" class="text-sm font-semibold text-emerald-950">বিষয় *</label>
                    <select id="subject" name="subject" required class="mt-1.5 min-h-11 w-full rounded-lg border border-line bg-white px-3 py-2 transition duration-200 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                        <option value="" @selected(! old('subject'))>বিষয় নির্বাচন করুন</option>
                        @foreach(\App\Models\ContactMessage::SUBJECTS as $key => $label)
                            <option value="{{ $key }}" @selected(old('subject') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="message" class="text-sm font-semibold text-emerald-950">বার্তা *</label>
                    <textarea id="message" name="message" rows="6" required maxlength="2000" class="mt-1.5 w-full rounded-lg border border-line px-3 py-2 leading-relaxed transition duration-200 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-100">{{ old('message') }}</textarea>
                </div>
                <button type="submit" class="btn-primary w-full sm:w-auto">বার্তা পাঠান</button>
            </div>
        </form>
    </div>

    <aside class="space-y-8" data-reveal data-reveal-delay="80">
        <div>
            <h2 class="section-title">কী বিষয়ে যোগাযোগ করবেন</h2>
            <ul class="mt-4 divide-y divide-line rounded-2xl border border-line bg-white px-5">
                @foreach($topics as $topic)
                    <li class="py-4">
                        <p class="font-bold text-emerald-950">{{ $topic['title'] }}</p>
                        <p class="mt-1 text-sm leading-relaxed text-stone-600">{{ $topic['body'] }}</p>
                    </li>
                @endforeach
            </ul>
        </div>

        <nav aria-label="দ্রুত লিংক">
            <h2 class="section-title">দ্রুত লিংক</h2>
            <ul class="mt-4 space-y-2">
                @foreach($quickLinks as $link)
                    <li>
                        <a href="{{ $link['url'] }}" class="group flex min-h-11 items-center justify-between gap-3 rounded-xl border border-line bg-white px-4 py-2.5 font-semibold text-emerald-950 transition duration-200 hover:border-emerald-200 hover:bg-emerald-50">
                            {{ $link['label'] }}
                            <svg class="h-4 w-4 shrink-0 text-amber-700 transition duration-200 group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </aside>
</section>
@endsection

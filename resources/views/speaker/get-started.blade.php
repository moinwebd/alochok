@extends('layouts.dashboard')

@section('title', 'বক্তা ড্যাশবোর্ড | আলোচক')
@section('page_title', 'ড্যাশবোর্ড')
@section('dashboard_area', 'speaker')
@section('content')
@php
    $status = $application?->status;
    $isAssistant = $user->isAssistant();
@endphp

<x-speaker.page-header
    title="স্বাগতম, {{ $user->name }}"
    subtitle="আপনার বক্তা অ্যাকাউন্টের কার্যক্রম এখানে পরিচালনা করুন। যাচাই সম্পন্ন হলেই বুকিং ক্যালেন্ডার ও বুকিং অনুরোধ চালু হবে।" />

@include('speaker.partials.profile-selector', ['selectorAction' => route('speaker.dashboard')])

@if(! empty($deletedProfile))
    <section class="speaker-section mt-6 max-w-3xl border-red-200 bg-red-50">
        <span class="badge-soft">প্রোফাইল সরানো হয়েছে</span>
        <h2 class="mt-3 text-xl font-bold text-emerald-950">“{{ $deletedProfile->name }}” প্রোফাইলটি অ্যাডমিন সরিয়ে দিয়েছেন</h2>
        <p class="mt-2 leading-relaxed text-stone-600">
            প্রোফাইলটি এখন আর প্রকাশ্যে দেখা যাচ্ছে না এবং নতুন বুকিং বা প্রশ্ন নেওয়া যাবে না।
            আগের বুকিং ও চ্যাটের ইতিহাস সংরক্ষিত আছে। প্রোফাইল ফেরত আনার বিষয়ে জানতে
            অ্যাডমিনের সঙ্গে <a href="{{ route('contact') }}" class="font-semibold text-emerald-800 underline">যোগাযোগ করুন</a>।
        </p>
    </section>
@endif

<div class="mt-6 grid items-start gap-6 xl:grid-cols-2">
    <x-dashboard.profile-completion
        :percent="$overview['percent']"
        :missing="$overview['missing']"
        :status-label="$overview['status_label']"
        :status-note="$overview['status_note']"
        :action-label="$overview['action_label']"
        :action-url="$overview['action_url']" />
    <x-dashboard.recent-activity :activities="$activities" />
</div>

@if($isAssistant && ! $speaker)
    <section class="speaker-section mt-6 max-w-3xl">
        <span class="badge-pending">সহকারী অ্যাকাউন্ট</span>
        <h2 class="mt-3 text-xl font-bold text-emerald-950">এখনো কোনো বক্তার প্রোফাইলের দায়িত্ব দেওয়া হয়নি</h2>
        <p class="mt-2 leading-relaxed text-stone-600">
            অ্যাডমিন কোনো বক্তার প্রোফাইলের সহকারী হিসেবে আপনাকে যুক্ত করলে ক্যালেন্ডার, বুকিং অনুরোধ,
            প্রোফাইল সম্পাদনা ও প্রশ্নোত্তর এই ড্যাশবোর্ডেই দেখা যাবে। ততক্ষণ চ্যাট ও বিজ্ঞপ্তি ব্যবহার করতে পারবেন।
        </p>
        <div class="mt-5 flex flex-wrap gap-2">
            <a href="{{ route('chat.index') }}" class="btn-outline">চ্যাট</a>
            <a href="{{ route('notifications.index') }}" class="btn-outline">বিজ্ঞপ্তি</a>
            <a href="{{ route('contact') }}" class="btn-outline">যোগাযোগ করুন</a>
        </div>
    </section>
@elseif($status === 'pending')
    <section class="speaker-section mt-6 max-w-3xl">
        <span class="badge-pending">আবেদন যাচাই চলছে</span>
        <h2 class="mt-3 text-xl font-bold text-emerald-950">আপনার আবেদন জমা হয়েছে</h2>
        <p class="mt-2 leading-relaxed text-stone-600">
            আবেদন জমা: {{ $application->created_at->format('d M Y') }}।
            অ্যাডমিন চারটি ধাপ যাচাই করছেন — পরিচয় ও নথি, ভিডিও কলে পরিচয় মেলানো,
            প্রতিষ্ঠান বা রেফারেন্স, আর অফিসিয়াল পেজ। কোনো ধাপে দরকার হলে অ্যাডমিন আপনার সঙ্গে যোগাযোগ করবেন।
            যাচাই অনুমোদিত না হওয়া পর্যন্ত প্রোফাইলটি প্রকাশ করা হবে না।
        </p>
        <ol class="mt-5 grid gap-3 sm:grid-cols-2">
            @foreach([
                ['step_identity', '০১', 'পরিচয় ও নথি'],
                ['step_video_call', '০২', 'ভিডিও কলে পরিচয় মেলানো'],
                ['step_institution', '০৩', 'প্রতিষ্ঠান বা রেফারেন্স'],
                ['step_social', '০৪', 'অফিসিয়াল পেজ মেলানো'],
            ] as [$field, $number, $label])
                <li class="rounded-xl border border-line bg-white p-4">
                    <p class="font-english text-sm font-bold text-gold">{{ $number }}</p>
                    <p class="mt-1 font-semibold text-emerald-950">{{ $label }}</p>
                    <p class="mt-1 text-sm {{ $application->{$field} ? 'text-emerald-800' : 'text-stone-500' }}">
                        {{ $application->{$field} ? 'সম্পন্ন' : 'অপেক্ষমাণ' }}
                    </p>
                </li>
            @endforeach
        </ol>
        @if($speaker)
            <p class="mt-5 text-sm leading-relaxed text-stone-600">
                অপেক্ষার সময়ে প্রোফাইলের তথ্য ঠিক করে রাখতে ও পুরোনো শিডিউল ক্যালেন্ডারে তুলে রাখতে পারবেন।
            </p>
            <div class="mt-3 flex flex-wrap gap-2">
                <a href="{{ route('speaker.profile.edit') }}" class="btn-outline">প্রোফাইল সম্পাদনা</a>
                <a href="{{ route('speaker.import') }}" class="btn-outline">পুরোনো শিডিউল তুলুন</a>
                <a href="{{ route('chat.index') }}" class="btn-outline">চ্যাট</a>
            </div>
        @endif
    </section>
@elseif($status === 'rejected')
    <section class="speaker-section mt-6 max-w-3xl">
        <span class="badge-rejected">আবেদন বাতিল হয়েছে</span>
        <h2 class="mt-3 text-xl font-bold text-emerald-950">আবার আবেদন করতে পারবেন</h2>
        @if($application->rejection_reason)
            <div class="mt-4 rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-red-900">
                <p class="text-sm font-semibold">বাতিলের কারণ</p>
                <p class="mt-1 leading-relaxed">{{ $application->rejection_reason }}</p>
            </div>
        @endif
        @if($isAssistant)
        <p class="mt-4 leading-relaxed text-stone-600">
            আবার আবেদন বক্তাকে নিজের অ্যাকাউন্ট থেকে করতে হবে — সহকারী অ্যাকাউন্ট থেকে যাচাইয়ের
            আবেদন করা যায় না। বক্তাকে কারণটি জানিয়ে নিজের অ্যাকাউন্ট থেকে আবার আবেদন করতে বলুন।
        </p>
        @else
        <p class="mt-4 leading-relaxed text-stone-600">
            কারণটি ঠিক করে — যেমন সঠিক নথি, হালনাগাদ প্রতিষ্ঠান বা রেফারেন্সের তথ্য দিয়ে —
            আবার আবেদন করুন। নতুন আবেদন আগের প্রোফাইলেই যুক্ত হবে, আলাদা প্রোফাইল তৈরি হবে না।
        </p>
        @endif
        <div class="mt-5 flex flex-wrap gap-2">
            @unless($isAssistant)
            <a href="{{ route('applications.create') }}" class="btn-primary">আবার আবেদন করুন</a>
            @endunless
            @if($speaker)
                <a href="{{ route('speaker.profile.edit') }}" class="btn-outline">প্রোফাইল সম্পাদনা</a>
            @endif
            <a href="{{ route('how_verification_works') }}" class="btn-outline">যাচাই কীভাবে হয়</a>
        </div>
    </section>
@elseif($status === 'approved')
    <section class="speaker-section mt-6 max-w-3xl">
        <span class="badge-approved">আবেদন অনুমোদিত</span>
        @if($speaker)
        <h2 class="mt-3 text-xl font-bold text-emerald-950">আবেদন অনুমোদিত — প্রোফাইলের যাচাই শেষ ধাপে</h2>
        <p class="mt-2 leading-relaxed text-stone-600">
            আপনার আবেদন অনুমোদিত হয়েছে এবং প্রোফাইলটি ({{ $speaker->name }}) তৈরি আছে, কিন্তু
            যাচাইকৃত হিসেবে চিহ্নিত হওয়া এখনো বাকি — তাই প্রোফাইলটি এখনো প্রকাশিত হয়নি।
            অপেক্ষার সময়ে প্রোফাইলের তথ্য ঠিক করে ও পুরোনো শিডিউল তুলে রাখতে পারবেন।
            দীর্ঘদিন এমন থাকলে অ্যাডমিনের সঙ্গে যোগাযোগ করুন।
        </p>
        <div class="mt-5 flex flex-wrap gap-2">
            <a href="{{ route('speaker.profile.edit') }}" class="btn-primary">প্রোফাইল সম্পাদনা</a>
            <a href="{{ route('speaker.import') }}" class="btn-outline">পুরোনো শিডিউল তুলুন</a>
            <a href="{{ route('contact') }}" class="btn-outline">যোগাযোগ করুন</a>
        </div>
        @else
        <h2 class="mt-3 text-xl font-bold text-emerald-950">প্রোফাইলটি খুঁজে পাওয়া যাচ্ছে না</h2>
        <p class="mt-2 leading-relaxed text-stone-600">
            আপনার আবেদন অনুমোদিত হিসেবে আছে, কিন্তু এই অ্যাকাউন্টের সঙ্গে যুক্ত বক্তা প্রোফাইলটি পাওয়া যাচ্ছে না।
            অনুগ্রহ করে অ্যাডমিনের সঙ্গে যোগাযোগ করুন — আমরা বিষয়টি দেখে ঠিক করে দেব।
        </p>
        <a href="{{ route('contact') }}" class="btn-primary mt-5 inline-flex">যোগাযোগ করুন</a>
        @endif
    </section>
@else
    <section class="speaker-section mt-6 max-w-3xl">
        <span class="badge-soft">শুরু করুন</span>
        <h2 class="mt-3 text-xl font-bold text-emerald-950">
            @if($speaker)
                আপনার প্রোফাইলের খসড়া আছে — এখন যাচাইয়ের আবেদন বাকি
            @else
                যাচাইয়ের আবেদন দিয়ে আপনার বক্তা প্রোফাইল তৈরি হবে
            @endif
        </h2>
        <p class="mt-2 leading-relaxed text-stone-600">
            আলোচকে প্রোফাইল প্রকাশ হয় শুধু পরিচয় যাচাইয়ের পর। আবেদন অনুমোদিত হলে এই ড্যাশবোর্ডে
            ২৪ মাসের ক্যালেন্ডার, বুকিং অনুরোধ, প্রোফাইল সম্পাদনা, প্রশ্নোত্তর, চ্যাট আর মাসের রিপোর্ট পাবেন।
        </p>
        <ol class="mt-5 grid gap-3 sm:grid-cols-2">
            <li class="rounded-xl border border-line bg-white p-4">
                <p class="font-english text-sm font-bold text-gold">01</p>
                <p class="mt-1 font-semibold text-emerald-950">আবেদন ও নথি</p>
                <p class="mt-1 text-sm leading-relaxed text-stone-600">আবেদনে এনআইডির ছবি দেওয়া বাধ্যতামূলক (সার্টিফিকেট ঐচ্ছিক) — শুধু অ্যাডমিন দেখবেন, কখনো প্রকাশ করা হয় না।</p>
            </li>
            <li class="rounded-xl border border-line bg-white p-4">
                <p class="font-english text-sm font-bold text-gold">02</p>
                <p class="mt-1 font-semibold text-emerald-950">ভিডিও কলে পরিচয় মেলানো</p>
                <p class="mt-1 text-sm leading-relaxed text-stone-600">অ্যাডমিন সরাসরি কথা বলে ছবি ও মানুষ এক কি না মেলাবেন।</p>
            </li>
            <li class="rounded-xl border border-line bg-white p-4">
                <p class="font-english text-sm font-bold text-gold">03</p>
                <p class="mt-1 font-semibold text-emerald-950">প্রতিষ্ঠান ও রেফারেন্স</p>
                <p class="mt-1 text-sm leading-relaxed text-stone-600">ডিগ্রির প্রতিষ্ঠান বা দুজন রেফারেন্স থেকে নিশ্চিত হওয়া হবে।</p>
            </li>
            <li class="rounded-xl border border-line bg-white p-4">
                <p class="font-english text-sm font-bold text-gold">04</p>
                <p class="mt-1 font-semibold text-emerald-950">অফিসিয়াল পেজ মেলানো</p>
                <p class="mt-1 text-sm leading-relaxed text-stone-600">আপনার অফিসিয়াল ফেসবুক বা ইউটিউব পেজের সঙ্গে প্রোফাইল মেলানো হবে।</p>
            </li>
        </ol>
        @if($isAssistant)
        <p class="mt-4 leading-relaxed text-stone-600">যাচাইয়ের আবেদন বক্তাকে নিজের অ্যাকাউন্ট থেকে করতে হবে — সহকারী অ্যাকাউন্ট থেকে আবেদন করা যায় না।</p>
        @endif
        <div class="mt-5 flex flex-wrap gap-2">
            @unless($isAssistant)
            <a href="{{ route('applications.create') }}" class="btn-primary">যাচাইয়ের আবেদন করুন</a>
            @endunless
            @if($speaker)
                <a href="{{ route('speaker.profile.edit') }}" class="btn-outline">প্রোফাইল সম্পাদনা</a>
                <a href="{{ route('speaker.import') }}" class="btn-outline">পুরোনো শিডিউল তুলুন</a>
            @endif
            <a href="{{ route('how_verification_works') }}" class="btn-outline">যাচাই কীভাবে হয়</a>
        </div>
    </section>
@endif
@endsection

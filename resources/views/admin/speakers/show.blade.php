@extends('layouts.dashboard')

@section('title', $speaker->name.' — অ্যাডমিন')
@section('page_title', 'বক্তা')
@section('dashboard_area', 'admin')
@section('content')
<x-admin.page-header :title="$speaker->name"
    :subtitle="collect([$speaker->designation, $speaker->institution, $speaker->district?->label()])->filter()->implode(' · ')"
    :back-url="route('admin.speakers.index')" back-label="বক্তা তালিকায় ফিরুন">
    <p class="admin-meta mt-2 flex flex-wrap items-center gap-x-2 gap-y-1">@if($speaker->trashed())<span class="admin-status-badge admin-status-red">মুছে ফেলা</span> · @endif অবস্থা: <span class="admin-status-badge admin-status-{{ match($speaker->status) { 'published' => 'green', 'pending' => 'amber', 'rejected' => 'red', default => 'neutral' } }}">{{ __('ui.common.'.$speaker->status) }}</span> · যাচাই: {{ $speaker->verified ? 'হ্যাঁ ('.$speaker->verified_at?->format('d M Y').')' : 'না' }} · পুনঃযাচাই: {{ $speaker->reverify_due_at?->format('d M Y') ?? '—' }}</p>
</x-admin.page-header>

@if($speaker->trashed())
    <div class="admin-section mt-5 border-red-200 bg-red-50">
        <h2 class="admin-panel-title">এই প্রোফাইলটি মুছে ফেলা হয়েছে</h2>
        <p class="admin-section-note">মুছে ফেলা হয়েছে: {{ $speaker->deleted_at?->format('d M Y') }}। প্রোফাইলটি তালিকা, হোমপেজ, সার্চ ও পাবলিক লিংক থেকে অদৃশ্য এবং নতুন বুকিং/প্রশ্ন নেওয়া যাচ্ছে না। বুকিং, রিভিউ ও চ্যাটের ইতিহাস নিচে সংরক্ষিত আছে।</p>
        <form method="POST" action="{{ route('admin.speakers.restore', $speaker) }}" class="mt-4" data-confirm="“{{ $speaker->name }}” প্রোফাইলটি আগের অবস্থায় ({{ __('ui.common.'.$speaker->status) }}{{ $speaker->verified ? ', যাচাইকৃত' : '' }}) ফেরত আনা হবে। নিশ্চিত?">
            @csrf<button type="submit" class="btn-primary btn-sm">প্রোফাইল ফেরত আনুন</button>
        </form>
    </div>
@endif

<div class="mt-5 grid gap-6 lg:grid-cols-2">
    @unless($speaker->trashed())
    <div class="admin-section">
        <h2 class="admin-panel-title">মালিক অ্যাকাউন্ট ও যাচাই আবেদন</h2>
        <p class="admin-section-note">বর্তমান মালিক: {{ $speaker->user?->name ?? 'কেউ নেই' }}@if($speaker->user) ({{ $speaker->user->email }})@endif</p>
        <form method="POST" action="{{ route('admin.speakers.link_owner', $speaker) }}" class="mt-4 flex flex-wrap items-end gap-2">
            @csrf
            <label class="admin-label min-w-0 flex-1 basis-56">বক্তা অ্যাকাউন্টের ইমেইল
                <input type="email" name="owner_email" required placeholder="বক্তা অ্যাকাউন্টের ইমেইল" class="admin-input">
            </label>
            <button type="submit" class="btn-primary btn-sm">মালিক যুক্ত করুন</button>
        </form>
        @if($speaker->verified)
            <p class="admin-help">প্রোফাইল ইতিমধ্যে যাচাইকৃত — মালিক যুক্ত করলে নতুন আবেদন তৈরি হবে না। বার্ষিক পুনঃযাচাই নিচের "পুনঃযাচাই" অংশ থেকে শুরু করুন।</p>
        @else
            <p class="admin-help">মালিক যুক্ত করলে অপেক্ষমাণ যাচাই আবেদন তৈরি হবে (আগে থেকে না থাকলে)।</p>
        @endif
        @if($speaker->applications->isNotEmpty())
            <ul class="mt-4 space-y-2 text-sm">
                @foreach($speaker->applications->sortByDesc('id') as $application)
                    <li class="flex flex-wrap items-center gap-x-2 gap-y-1"><a href="{{ route('admin.verification.show', $application) }}" class="admin-panel-link">যাচাই আবেদন #{{ $application->id }}</a> <x-admin.status-badge :status="$application->status" /> <span class="admin-meta">{{ $application->created_at->format('d M Y') }}</span></li>
                @endforeach
            </ul>
        @endif
    </div>
    @endunless
    @if($speaker->needs_re_review && ! $speaker->trashed())
    <div class="admin-section border-amber-200 bg-amber-50">
        <h2 class="admin-panel-title">আবার দেখুন — যাচাইয়ের পর তথ্য বদলেছে</h2>
        <p class="admin-section-note">বদলেছে: <strong>{{ implode(', ', $speaker->reReviewFieldLabels()) }}</strong>@if($speaker->re_review_requested_at) · {{ $speaker->re_review_requested_at->format('d M Y H:i') }}@endif। যাচাই ব্যাজ এখনো প্রকাশিত আছে — তথ্য ঠিক থাকলে পতাকা সরান, সন্দেহ থাকলে পুনঃযাচাই শুরু করুন অথবা প্রকাশ থেকে সরান।</p>
        <form method="POST" action="{{ route('admin.speakers.clear_re_review', $speaker) }}" class="mt-3" data-confirm="বদলানো তথ্য দেখেছেন এবং ঠিক আছে বলে পতাকা সরানো হবে। নিশ্চিত?">
            @csrf<button type="submit" class="btn-primary btn-sm">দেখেছি — পতাকা সরান</button>
        </form>
    </div>
    @endif
    @if($speaker->verified && ! $speaker->trashed())
    <div class="admin-section">
        <h2 class="admin-panel-title">পুনঃযাচাই</h2>
        <p class="admin-section-note">পরের পুনঃযাচাইয়ের মেয়াদ: {{ $speaker->reverify_due_at?->format('d M Y') ?? '—' }}@if($speaker->reverify_due_at && $speaker->reverify_due_at->isPast()) <span class="font-semibold text-amber-800">(মেয়াদ পেরিয়েছে)</span>@endif</p>
        @php
            $pendingApp = $speaker->applications->firstWhere('status', 'pending');
            $lastReverify = $speaker->applications->where('is_reverification', true)->sortByDesc('id')->first();
        @endphp
        @if($pendingApp)
            <p class="mt-3 text-sm">একটি যাচাই আবেদন অপেক্ষমাণ আছে: <a href="{{ route('admin.verification.show', $pendingApp) }}" class="admin-panel-link">আবেদন #{{ $pendingApp->id }} দেখুন</a>{{ $pendingApp->is_reverification ? ' (পুনঃযাচাই)' : '' }}। প্রোফাইল প্রকাশিতই আছে।</p>
        @else
            @if($lastReverify?->status === 'rejected')
                <p class="mt-2 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-900">শেষ পুনঃযাচাই বাতিল হয়েছে ({{ $lastReverify->reviewed_at?->format('d M Y') }}): {{ $lastReverify->rejection_reason }} — প্রোফাইল এখনো প্রকাশিত আছে। আবার পুনঃযাচাই শুরু করুন অথবা প্রকাশ থেকে সরান।</p>
            @endif
            <form method="POST" action="{{ route('admin.speakers.reverify', $speaker) }}" class="mt-3" data-confirm="পুনঃযাচাই শুরু হবে। প্রোফাইল প্রকাশিতই থাকবে। নিশ্চিত?">
                @csrf<button type="submit" class="btn-primary btn-sm">পুনঃযাচাই শুরু করুন</button>
            </form>
            <p class="admin-help">যাচাই চলাকালীন প্রোফাইল প্রকাশিতই থাকবে — অনুমোদনে মেয়াদ এক বছর বাড়বে।</p>
        @endif
    </div>
    @endif
    @unless($speaker->trashed())
    <div class="admin-section">
        <h2 class="admin-panel-title">সহকারী নির্ধারণ</h2>
        <p class="admin-section-note">সহকারী বক্তার হয়ে ক্যালেন্ডার ও চ্যাট চালাতে পারবেন। সহকারীর অ্যাকাউন্ট আগে থাকতে হবে।</p>
        <form method="POST" action="{{ route('admin.speakers.assistant', $speaker) }}" class="mt-4 flex flex-wrap items-end gap-2">
            @csrf
            <label class="admin-label min-w-0 flex-1 basis-56">সহকারীর ইমেইল
                <input type="email" name="email" value="{{ $speaker->assistant?->email }}" placeholder="সহকারীর ইমেইল" class="admin-input">
            </label>
            <button type="submit" class="btn-primary btn-sm">সংরক্ষণ</button>
        </form>
        <p class="mt-3 text-sm">বর্তমান সহকারী: {{ $speaker->assistant?->name ?? 'কেউ নেই' }}</p>
        <p class="admin-help">সহকারী সরাতে ইমেইল ঘর খালি করে "সংরক্ষণ" চাপুন।</p>
    </div>
    @endunless
    @unless($speaker->trashed())
    <div class="admin-section">
        <h2 class="admin-panel-title">ক্যাটাগরি</h2>
        <p class="admin-section-note">বর্তমান: {{ $speaker->categoryLabel() }} · বিষয়ের তালিকা ক্যাটাগরি অনুযায়ী বদলায়।</p>
        <form method="POST" action="{{ route('admin.speakers.category', $speaker) }}" class="mt-4 flex flex-wrap items-end gap-2">
            @csrf
            <label class="admin-label min-w-0 flex-1 basis-56">ক্যাটাগরি
                <select name="category" class="admin-input">
                    @foreach(\App\Models\Speaker::CATEGORIES as $key => $label)
                    <option value="{{ $key }}" @selected($speaker->category === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="btn-primary btn-sm">সংরক্ষণ</button>
        </form>
    </div>
    @endunless
    @unless($speaker->trashed())
    <div class="admin-section">
        <h2 class="admin-panel-title">বক্তার হয়ে বুকিং বসান</h2>
        <form method="POST" action="{{ route('admin.speakers.book', $speaker) }}" class="mt-4 space-y-3">
            @csrf
            <label class="admin-label">আয়োজকের ইমেইল *
                <input type="email" name="organiser_email" required placeholder="আয়োজকের ইমেইল *" class="admin-input">
            </label>
            <label class="admin-label">তারিখ *
                <input type="date" name="date" required min="{{ today()->toDateString() }}" class="admin-input">
            </label>
            <label class="admin-label">জেলা
                <input type="text" name="district" placeholder="জেলা" class="admin-input">
            </label>
            <label class="admin-label">অনুষ্ঠানের ধরন
                <input type="text" name="event_type" placeholder="অনুষ্ঠানের ধরন (যেমন: ওয়াজ মাহফিল)" class="admin-input">
            </label>
            <label class="admin-label">বিস্তারিত (ঐচ্ছিক)
                <textarea name="details" rows="2" placeholder="বিস্তারিত (ঐচ্ছিক)" class="admin-input"></textarea>
            </label>
            <button type="submit" class="btn-primary btn-sm">বুকিং বসান ও নিশ্চিত করুন</button>
        </form>
    </div>
    @endunless
    @unless($speaker->trashed())
    <div class="admin-section">
        <h2 class="admin-panel-title">পুরোনো বুকড তারিখ তুলুন</h2>
        <form method="POST" action="{{ route('admin.speakers.import', $speaker) }}" class="mt-4 space-y-3">
            @csrf
            <label class="admin-label">জেলা (ঐচ্ছিক)
                <input type="text" name="district" placeholder="জেলা (ঐচ্ছিক)" class="admin-input">
            </label>
            <label class="admin-label">তারিখের তালিকা (প্রতি লাইনে একটি)
                <textarea name="dates" rows="4" required placeholder="2026-12-20&#10;2026-12-25" class="admin-input font-mono text-sm"></textarea>
            </label>
            <button type="submit" class="btn-primary btn-sm">তুলুন</button>
        </form>
    </div>
    @endunless
    @unless($speaker->trashed())
    <div class="admin-section">
        <h2 class="admin-panel-title">প্রকাশনা ও মুছে ফেলা</h2>
        @if($speaker->status === 'published')
            <form method="POST" action="{{ route('admin.speakers.unpublish', $speaker) }}" data-confirm="প্রোফাইলটি প্রকাশ থেকে সরানো হবে। যাচাইয়ের তথ্য থাকবে। নিশ্চিত?">
                @csrf<button type="submit" class="btn-outline-danger btn-sm">প্রকাশ থেকে সরান</button>
            </form>
            <p class="mt-3 text-sm"><a href="{{ route('speakers.show', $speaker->slug) }}" target="_blank" rel="noopener" class="admin-panel-link">পাবলিক প্রোফাইল দেখুন</a></p>
        @elseif($speaker->verified)
            <p class="text-sm text-stone-600">প্রোফাইল যাচাইকৃত কিন্তু প্রকাশিত নয়।</p>
            <form method="POST" action="{{ route('admin.speakers.republish', $speaker) }}" class="mt-2">
                @csrf<button type="submit" class="btn-primary btn-sm">আবার প্রকাশ করুন</button>
            </form>
        @else
            <p class="text-sm text-stone-600">যাচাই সম্পন্ন হয়নি — প্রকাশ করা যাবে না।</p>
        @endif
        <div class="mt-5 border-t border-line pt-4">
            <form method="POST" action="{{ route('admin.speakers.destroy', $speaker) }}" data-confirm="“{{ $speaker->name }}” প্রোফাইলটি মুছে ফেলা হবে। প্রোফাইলটি তালিকা, হোমপেজ ও পাবলিক লিংক থেকে অদৃশ্য হয়ে যাবে এবং নতুন বুকিং/প্রশ্ন নেওয়া যাবে না। বুকিং ও রিভিউয়ের ইতিহাস সংরক্ষিত থাকবে এবং পরে ফেরত আনা যাবে। নিশ্চিত?">
                @csrf<button type="submit" class="btn-outline-danger btn-sm">প্রোফাইল মুছে ফেলুন</button>
            </form>
            <p class="admin-help">মুছে ফেললে প্রোফাইল সব জায়গা থেকে অদৃশ্য হবে; ইতিহাস থাকবে এবং “মুছে ফেলা” তালিকা থেকে ফেরত আনা যাবে। স্থায়ীভাবে মোছার ব্যবস্থা নেই।</p>
        </div>
    </div>
    @endunless
    <div class="admin-section lg:col-span-2">
        <h2 class="admin-panel-title">ইতিহাস</h2>
        <div class="mt-4 grid gap-6 md:grid-cols-2 text-sm">
            <div>
                <h3 class="font-semibold text-emerald-950">সাম্প্রতিক বুকিং</h3>
                <ul class="mt-2 space-y-2">
                    @forelse($speaker->bookings->sortByDesc('id')->take(10) as $booking)
                        <li class="flex flex-wrap items-center gap-x-2 gap-y-1"><a href="{{ route('bookings.show', $booking) }}" class="admin-panel-link">{{ $booking->date->format('d M Y') }}</a> <span>{{ $booking->organiser->name }}</span> <x-admin.status-badge :status="$booking->status" /></li>
                    @empty<li class="admin-empty-state">কোনো বুকিং নেই।</li>@endforelse
                </ul>
            </div>
            <div>
                <h3 class="font-semibold text-emerald-950">রিভিউ</h3>
                <ul class="mt-2 space-y-2">
                    @forelse($speaker->reviews->sortByDesc('id')->take(10) as $review)
                        <li class="flex flex-wrap items-center gap-x-2 gap-y-1"><a href="{{ route('admin.reviews.index', ['status' => $review->status]) }}" class="admin-panel-link">{{ $review->rating }} / ৫</a> <span>{{ $review->organiser?->name ?? '—' }}</span> <x-admin.status-badge :status="$review->status" />@if($review->body) — {{ \Illuminate\Support\Str::limit($review->body, 80) }}@endif</li>
                    @empty<li class="admin-empty-state">কোনো রিভিউ নেই।</li>@endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection

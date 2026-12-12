@extends('layouts.dashboard')

@section('title', 'অ্যাডমিন ড্যাশবোর্ড — আলোচক')
@section('page_title', 'ড্যাশবোর্ড')
@section('dashboard_area', 'admin')
@section('content')
@php
    $bnDigits = fn ($text) => strtr((string) $text, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    $todayBn = $bnDigits(now()->locale('bn')->isoFormat('dddd, D MMMM YYYY'));
@endphp

{{-- 1. Welcome --}}
<div class="admin-welcome">
    <div class="min-w-0">
        <h1 class="text-2xl font-bold leading-tight text-emerald-950 sm:text-3xl">স্বাগতম, {{ auth()->user()->name }}</h1>
        <p class="mt-1 text-[15px] text-stone-600">আপনার প্ল্যাটফর্মের সামগ্রিক কার্যক্রম এক নজরে দেখুন।</p>
        <p class="mt-1 text-sm font-semibold text-stone-500">{{ $todayBn }}</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="admin-refresh" title="পেজটি আবার লোড করে সর্বশেষ সংখ্যা দেখুন">
        <x-dashboard.icon name="refresh" class="h-4 w-4" />
        <span>রিফ্রেশ</span>
    </a>
</div>

{{-- 2. Primary statistics --}}
<section class="mt-6" aria-label="প্রধান পরিসংখ্যান">
    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3 xl:grid-cols-6">
        <x-admin.stat-card label="অপেক্ষমাণ যাচাই" :value="$pendingApplications" :href="route('admin.verification.index')" icon="badge" tone="amber" />
        <x-admin.stat-card label="প্রকাশিত বক্তা" :value="$publishedSpeakers" :href="route('admin.speakers.index')" icon="users" tone="green" />
        <x-admin.stat-card label="অপেক্ষমাণ বুকিং" :value="$requestedBookings" :href="route('admin.bookings.index', ['status' => 'requested'])" icon="inbox" tone="amber" />
        <x-admin.stat-card label="নিশ্চিত বুকিং" :value="$confirmedBookings" :href="route('admin.bookings.index', ['status' => 'confirmed'])" icon="calendar-check" tone="green" />
        <x-admin.stat-card label="অপেক্ষমাণ রিভিউ" :value="$pendingReviews" :href="route('admin.reviews.index', ['status' => 'pending'])" icon="star" tone="amber" />
        <x-admin.stat-card label="অপেক্ষমাণ রিপোর্ট" :value="$pendingReports" :href="route('admin.reports.index', ['status' => 'pending'])" icon="flag" tone="red" />
    </div>
</section>

@if(($reverifyDue ?? collect())->isNotEmpty())
    <section class="admin-panel mt-5 border-amber-200 bg-amber-100">
        <h2 class="font-semibold text-amber-900">পুনঃযাচাই বাকি (মোট {{ $reverifyDueTotal ?? $reverifyDue->count() }} জন)</h2>
        <ul class="mt-2 space-y-1 text-sm text-amber-900">
            @foreach($reverifyDue as $speaker)
                @php $lastReverify = $speaker->applications->first(); @endphp
                <li><a href="{{ route('admin.speakers.show', $speaker) }}" class="font-semibold underline">{{ $speaker->name }}</a> · মেয়াদ: {{ $speaker->reverify_due_at?->format('d M Y') }}@if($speaker->user) · {{ $speaker->user->email }}@endif
                    @if($lastReverify?->status === 'pending')
                        · <span class="font-semibold">পুনঃযাচাই চলছে</span> (<a href="{{ route('admin.verification.show', $lastReverify) }}" class="underline">আবেদন দেখুন</a>)
                    @elseif($lastReverify?->status === 'rejected')
                        · <span class="font-semibold text-red-800">পুনঃযাচাই বাতিল হয়েছে ({{ $lastReverify->reviewed_at?->format('d M Y') }}): {{ $lastReverify->rejection_reason }}</span> — প্রোফাইল এখনো প্রকাশিত আছে; আবার পুনঃযাচাই শুরু করুন অথবা প্রকাশ থেকে সরান।
                    @endif
                </li>
            @endforeach
        </ul>
        @if(($reverifyDueTotal ?? 0) > $reverifyDue->count())
            <p class="mt-2 text-sm"><a href="{{ route('admin.speakers.index', ['reverify' => 'due']) }}" class="font-semibold text-amber-900 underline">সব {{ $reverifyDueTotal }} জনের পূর্ণ তালিকা দেখুন</a></p>
        @endif
        <p class="mt-2 text-sm text-amber-900">বক্তার প্রোফাইল পাতা থেকে "পুনঃযাচাই শুরু করুন" চাপুন — যাচাই চলাকালীন প্রোফাইল প্রকাশিতই থাকবে, কোনো বিরতি হবে না।</p>
    </section>
@endif

{{-- 3. Quick actions (existing routes only) --}}
<section class="mt-8" aria-label="দ্রুত কাজ">
    <h2 class="admin-section-title">দ্রুত কাজ</h2>
    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
        @foreach([
            ['যাচাই আবেদন দেখুন', route('admin.verification.index'), 'badge'],
            ['বুকিং পরিচালনা', route('admin.bookings.index'), 'calendar-check'],
            ['প্রার্থী তালিকা', route('admin.prospects.index'), 'user-search'],
            ['রিপোর্ট পর্যালোচনা', route('admin.reports.index', ['status' => 'pending']), 'flag'],
            ['নতুন ব্লগ লেখা', route('admin.blog.create'), 'pen'],
            ['যোগাযোগ বার্তা', route('admin.contact.index', ['filter' => 'unread']), 'mail'],
        ] as [$actionLabel, $actionHref, $actionIcon])
            <a href="{{ $actionHref }}" class="admin-quick-action">
                <span class="admin-quick-icon"><x-dashboard.icon :name="$actionIcon" class="h-5 w-5" /></span>
                <span class="min-w-0 flex-1 font-semibold leading-snug">{{ $actionLabel }}</span>
                <x-dashboard.icon name="arrow-right" class="h-4 w-4 shrink-0 text-stone-400" />
            </a>
        @endforeach
    </div>
</section>

{{-- 4. Secondary statistics, grouped --}}
<section class="mt-8" aria-label="আরও পরিসংখ্যান">
    <h2 class="admin-section-title">পর্যালোচনা ও আর্থিক</h2>
    <div class="mt-3 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3 xl:grid-cols-6">
        <x-admin.stat-card compact label="অপেক্ষমাণ প্রিমিয়াম" :value="$pendingPremium" :href="route('admin.premium.requests', ['status' => 'pending'])" icon="premium" tone="amber" />
        <x-admin.stat-card compact label="অপেক্ষমাণ পেমেন্ট" :value="$pendingPayments" :href="route('admin.payments.index', ['status' => 'pending'])" icon="wallet" tone="amber" />
        <x-admin.stat-card compact label="প্রশ্নোত্তর — প্রকাশের সিদ্ধান্ত বাকি" :value="$pendingQuestions" :href="route('admin.blog.index').'#proshnottor'" icon="help" tone="amber" />
        <x-admin.stat-card compact label="প্রশ্ন — বক্তার উত্তর বাকি" :value="$unansweredQuestions ?? 0" :href="route('admin.blog.index').'#proshnottor'" icon="chat" tone="neutral" />
        <x-admin.stat-card compact label="খসড়া লেখা" :value="$draftPosts" :href="route('admin.blog.index', ['status' => 'draft'])" icon="blog" tone="neutral" />
        <x-admin.stat-card compact label="প্রার্থী — যোগাযোগ হয়নি" :value="$prospectsNotContacted" :href="route('admin.prospects.index', ['status' => 'not_contacted'])" icon="user-search" tone="neutral" />
    </div>

    <h2 class="admin-section-title mt-6">প্রার্থী ও যোগাযোগ</h2>
    <div class="mt-3 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3">
        <x-admin.stat-card compact label="প্রার্থী — যোগাযোগ/যাচাই চলছে" :value="$prospectsInProgress" :href="route('admin.prospects.index', ['status' => 'in_progress'])" icon="activity" tone="amber" />
        <x-admin.stat-card compact label="প্রার্থী — যাচাই সম্পন্ন" :value="$prospectsVerified" :href="route('admin.prospects.index', ['status' => 'verified'])" icon="check" tone="green" />
        <x-admin.stat-card compact label="অপঠিত যোগাযোগ বার্তা" :value="$unreadContact ?? 0" :href="route('admin.contact.index', ['filter' => 'unread'])" icon="mail" tone="amber" />
    </div>
    <p class="mt-3 text-sm text-stone-600"><a href="{{ route('admin.prospects.index') }}" class="font-semibold text-emerald-800 underline">প্রার্থী পাইপলাইন দেখুন</a> — মোট {{ $prospectsTotal ?? 0 }} জন প্রার্থী, কেউ যাচাইকৃত নন যতক্ষণ না ৪ ধাপের যাচাই শেষ হয়।</p>
</section>

{{-- 5. Recent applications + recent bookings --}}
<div class="mt-8 grid gap-4 lg:grid-cols-2">
    <section class="admin-panel" aria-label="সাম্প্রতিক যাচাই আবেদন">
        <div class="flex items-center justify-between gap-3">
            <h2 class="admin-panel-title">সাম্প্রতিক যাচাই আবেদন</h2>
            <a href="{{ route('admin.verification.index') }}" class="admin-panel-link">যাচাইকেন্দ্রে যান</a>
        </div>
        <ul class="mt-2 divide-y divide-stone-100">
            @forelse($recentApplications as $app)
                <li class="admin-activity-row">
                    <span class="min-w-0">
                        <span class="block truncate font-semibold text-emerald-950">{{ $app->speaker->name }}</span>
                        <span class="block text-[13px] text-stone-500">{{ $app->created_at->format('d M Y') }}</span>
                    </span>
                    <x-admin.status-badge :status="$app->status" />
                    <a href="{{ route('admin.verification.show', $app) }}" class="admin-row-action">দেখুন</a>
                </li>
            @empty
                <li class="admin-empty">এখনো কোনো নতুন আবেদন নেই।</li>
            @endforelse
        </ul>
    </section>

    <section class="admin-panel" aria-label="সাম্প্রতিক বুকিং">
        <div class="flex items-center justify-between gap-3">
            <h2 class="admin-panel-title">সাম্প্রতিক বুকিং</h2>
            <a href="{{ route('admin.bookings.index') }}" class="admin-panel-link">সব বুকিং দেখুন</a>
        </div>
        <ul class="mt-2 divide-y divide-stone-100">
            @forelse($recentBookings as $booking)
                <li class="admin-activity-row">
                    <span class="min-w-0">
                        <span class="block truncate font-semibold text-emerald-950">{{ $booking->speaker->name }}</span>
                        <span class="block text-[13px] text-stone-500">{{ $booking->date->format('d M Y') }} · আয়োজক: {{ $booking->organiser->name }}</span>
                    </span>
                    <x-admin.status-badge :status="$booking->status" />
                    <a href="{{ route('bookings.show', $booking) }}" class="admin-row-action">দেখুন</a>
                </li>
            @empty
                <li class="admin-empty">এখনো কোনো বুকিং নেই।</li>
            @endforelse
        </ul>
    </section>
</div>

{{-- 6. Recent communication --}}
<div class="mt-4 grid gap-4 lg:grid-cols-2">
    <section class="admin-panel" aria-label="সাম্প্রতিক কথোপকথন">
        <div class="flex items-center justify-between gap-3">
            <h2 class="admin-panel-title">সাম্প্রতিক কথোপকথন</h2>
            <a href="{{ route('chat.index') }}" class="admin-panel-link">সব চ্যাট দেখুন</a>
        </div>
        <ul class="mt-2 divide-y divide-stone-100">
            @forelse($recentThreads as $thread)
                <li class="admin-activity-row">
                    <span class="min-w-0">
                        <span class="block truncate font-semibold text-emerald-950">{{ $thread->speaker->name }}</span>
                        <span class="block truncate text-[13px] text-stone-500">আয়োজক: {{ $thread->organiser->name }} · {{ $thread->last_message_at->format('d M Y') }}</span>
                    </span>
                    <a href="{{ route('chat.show', $thread) }}" class="admin-row-action">খুলুন</a>
                </li>
            @empty
                <li class="admin-empty">এখনো কোনো কথোপকথন নেই।</li>
            @endforelse
        </ul>
    </section>

    <section class="admin-panel" aria-label="সাম্প্রতিক যোগাযোগ বার্তা">
        <div class="flex items-center justify-between gap-3">
            <h2 class="admin-panel-title">সাম্প্রতিক যোগাযোগ বার্তা</h2>
            <a href="{{ route('admin.contact.index') }}" class="admin-panel-link">সব বার্তা দেখুন</a>
        </div>
        <ul class="mt-2 divide-y divide-stone-100">
            @forelse($recentContactMessages as $message)
                <li class="admin-activity-row">
                    <span class="min-w-0">
                        <span class="block truncate font-semibold text-emerald-950">{{ $message->name }}</span>
                        <span class="block truncate text-[13px] text-stone-500">{{ $message->created_at->format('d M Y') }} · {{ \Illuminate\Support\Str::limit($message->message, 60) }}</span>
                    </span>
                    @if(! $message->read_at)
                        <span class="admin-status-badge admin-status-amber">অপঠিত</span>
                    @endif
                    <a href="{{ route('admin.contact.index', ['filter' => 'unread']) }}" class="admin-row-action">দেখুন</a>
                </li>
            @empty
                <li class="admin-empty">এখনো কোনো যোগাযোগ বার্তা নেই।</li>
            @endforelse
        </ul>
    </section>
</div>
@endsection

@extends('layouts.dashboard')

@section('title', 'অ্যাডমিন ড্যাশবোর্ড — আলোচক')
@section('page_title', 'ড্যাশবোর্ড')
@section('dashboard_area', 'admin')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">অ্যাডমিন ড্যাশবোর্ড</h1>
<div class="mt-5 grid gap-4 sm:grid-cols-3 lg:grid-cols-6">
    <a href="{{ route('admin.verification.index') }}" class="rounded-lg border border-line bg-white p-4 hover:ring-2 hover:ring-emerald-700"><p class="text-2xl font-bold">{{ $pendingApplications }}</p><p class="text-sm text-stone-600">অপেক্ষমাণ যাচাই</p></a>
    <a href="{{ route('admin.speakers.index') }}" class="rounded-lg border border-line bg-white p-4 hover:ring-2 hover:ring-emerald-700"><p class="text-2xl font-bold">{{ $publishedSpeakers }}</p><p class="text-sm text-stone-600">প্রকাশিত বক্তা</p></a>
    <a href="{{ route('admin.bookings.index', ['status' => 'requested']) }}" class="rounded-lg border border-line bg-white p-4 hover:ring-2 hover:ring-emerald-700"><p class="text-2xl font-bold">{{ $requestedBookings }}</p><p class="text-sm text-stone-600">অপেক্ষমাণ বুকিং</p></a>
    <a href="{{ route('admin.bookings.index', ['status' => 'confirmed']) }}" class="rounded-lg border border-line bg-white p-4 hover:ring-2 hover:ring-emerald-700"><p class="text-2xl font-bold">{{ $confirmedBookings }}</p><p class="text-sm text-stone-600">নিশ্চিত বুকিং</p></a>
    <a href="{{ route('admin.reviews.index', ['status' => 'pending']) }}" class="rounded-lg border border-line bg-white p-4 hover:ring-2 hover:ring-emerald-700"><p class="text-2xl font-bold">{{ $pendingReviews }}</p><p class="text-sm text-stone-600">অপেক্ষমাণ রিভিউ</p></a>
    <a href="{{ route('admin.reports.index', ['status' => 'pending']) }}" class="rounded-lg border border-line bg-white p-4 hover:ring-2 hover:ring-emerald-700"><p class="text-2xl font-bold">{{ $pendingReports }}</p><p class="text-sm text-stone-600">অপেক্ষমাণ রিপোর্ট</p></a>
    <a href="{{ route('admin.premium.requests', ['status' => 'pending']) }}" class="rounded-lg border border-line bg-white p-4 hover:ring-2 hover:ring-emerald-700"><p class="text-2xl font-bold">{{ $pendingPremium }}</p><p class="text-sm text-stone-600">অপেক্ষমাণ প্রিমিয়াম</p></a>
    <a href="{{ route('admin.payments.index', ['status' => 'pending']) }}" class="rounded-lg border border-line bg-white p-4 hover:ring-2 hover:ring-emerald-700"><p class="text-2xl font-bold">{{ $pendingPayments }}</p><p class="text-sm text-stone-600">অপেক্ষমাণ পেমেন্ট</p></a>
    <a href="{{ route('admin.blog.index') }}" class="rounded-lg border border-line bg-white p-4 hover:ring-2 hover:ring-emerald-700"><p class="text-2xl font-bold">{{ $pendingQuestions }}</p><p class="text-sm text-stone-600">প্রশ্নোত্তর — প্রকাশের সিদ্ধান্ত বাকি</p></a>
    <a href="{{ route('admin.blog.index') }}" class="rounded-lg border border-line bg-white p-4 hover:ring-2 hover:ring-emerald-700"><p class="text-2xl font-bold">{{ $unansweredQuestions ?? 0 }}</p><p class="text-sm text-stone-600">প্রশ্ন — বক্তার উত্তর বাকি</p></a>
    <a href="{{ route('admin.blog.index', ['status' => 'draft']) }}" class="rounded-lg border border-line bg-white p-4 hover:ring-2 hover:ring-emerald-700"><p class="text-2xl font-bold">{{ $draftPosts }}</p><p class="text-sm text-stone-600">খসড়া লেখা</p></a>
    <a href="{{ route('admin.prospects.index', ['status' => 'not_contacted']) }}" class="rounded-lg border border-line bg-white p-4 hover:ring-2 hover:ring-emerald-700"><p class="text-2xl font-bold">{{ $prospectsNotContacted }}</p><p class="text-sm text-stone-600">প্রার্থী — যোগাযোগ হয়নি</p></a>
    <a href="{{ route('admin.prospects.index', ['status' => 'in_progress']) }}" class="rounded-lg border border-line bg-white p-4 hover:ring-2 hover:ring-emerald-700"><p class="text-2xl font-bold">{{ $prospectsInProgress }}</p><p class="text-sm text-stone-600">প্রার্থী — যোগাযোগ/যাচাই চলছে</p></a>
    <a href="{{ route('admin.prospects.index', ['status' => 'verified']) }}" class="rounded-lg border border-line bg-white p-4 hover:ring-2 hover:ring-emerald-700"><p class="text-2xl font-bold">{{ $prospectsVerified }}</p><p class="text-sm text-stone-600">প্রার্থী — যাচাই সম্পন্ন</p></a>
    <a href="{{ route('admin.contact.index', ['filter' => 'unread']) }}" class="rounded-lg border border-line bg-white p-4 hover:ring-2 hover:ring-emerald-700"><p class="text-2xl font-bold">{{ $unreadContact ?? 0 }}</p><p class="text-sm text-stone-600">অপঠিত যোগাযোগ বার্তা</p></a>
</div>
@if(($reverifyDue ?? collect())->isNotEmpty())
    <section class="mt-5 rounded-lg border border-amber-200 bg-amber-100 p-5">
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
<p class="mt-3 text-sm text-stone-600"><a href="{{ route('admin.prospects.index') }}" class="text-emerald-800 underline">প্রার্থী পাইপলাইন দেখুন</a> — মোট {{ $prospectsTotal ?? 0 }} জন প্রার্থী, কেউ যাচাইকৃত নন যতক্ষণ না ৪ ধাপের যাচাই শেষ হয়।</p>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <section class="rounded-lg border border-line bg-white p-5">
        <h2 class="font-semibold text-emerald-900">সাম্প্রতিক যাচাই আবেদন</h2>
        <ul class="mt-3 space-y-2 text-sm">
            @forelse($recentApplications as $app)
                <li class="flex justify-between gap-2"><span>{{ $app->speaker->name }} · {{ $app->created_at->format('d M Y') }}</span><a href="{{ route('admin.verification.show', $app) }}" class="text-emerald-800 underline">দেখুন</a></li>
            @empty
                <li class="text-stone-500">কোনো অপেক্ষমাণ আবেদন নেই।</li>
            @endforelse
        </ul>
        <a href="{{ route('admin.verification.index') }}" class="btn-outline btn-sm mt-4 inline-block">যাচাইকেন্দ্রে যান</a>
    </section>
    <section class="rounded-lg border border-line bg-white p-5">
        <h2 class="font-semibold text-emerald-900">সাম্প্রতিক বুকিং</h2>
        <ul class="mt-3 space-y-2 text-sm">
            @forelse($recentBookings as $booking)
                <li>{{ $booking->speaker->name }} · {{ $booking->date->format('d M Y') }} · {{ __('ui.status.'.$booking->status) }}</li>
            @empty
                <li class="text-stone-500">কোনো বুকিং নেই।</li>
            @endforelse
        </ul>
        <a href="{{ route('admin.bookings.index') }}" class="btn-outline btn-sm mt-4 inline-block">সব বুকিং দেখুন</a>
    </section>
</div>
@endsection

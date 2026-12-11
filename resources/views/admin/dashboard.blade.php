@extends('layouts.admin')

@section('title', 'অ্যাডমিন ড্যাশবোর্ড — আলোচক')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">অ্যাডমিন ড্যাশবোর্ড</h1>
<div class="mt-5 grid gap-4 sm:grid-cols-3 lg:grid-cols-6">
    <div class="rounded-lg border border-line bg-white p-4"><p class="text-2xl font-bold">{{ $pendingApplications }}</p><p class="text-sm text-stone-600">অপেক্ষমাণ যাচাই</p></div>
    <div class="rounded-lg border border-line bg-white p-4"><p class="text-2xl font-bold">{{ $publishedSpeakers }}</p><p class="text-sm text-stone-600">প্রকাশিত বক্তা</p></div>
    <div class="rounded-lg border border-line bg-white p-4"><p class="text-2xl font-bold">{{ $requestedBookings }}</p><p class="text-sm text-stone-600">অপেক্ষমাণ বুকিং</p></div>
    <div class="rounded-lg border border-line bg-white p-4"><p class="text-2xl font-bold">{{ $confirmedBookings }}</p><p class="text-sm text-stone-600">নিশ্চিত বুকিং</p></div>
    <div class="rounded-lg border border-line bg-white p-4"><p class="text-2xl font-bold">{{ $pendingReviews }}</p><p class="text-sm text-stone-600">অপেক্ষমাণ রিভিউ</p></div>
    <div class="rounded-lg border border-line bg-white p-4"><p class="text-2xl font-bold">{{ $pendingReports }}</p><p class="text-sm text-stone-600">অপেক্ষমাণ রিপোর্ট</p></div>
</div>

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

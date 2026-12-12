@extends('layouts.dashboard')

@section('title', 'মাসের রিপোর্ট | আলোচক')
@section('page_title', 'মাসের রিপোর্ট')
@section('dashboard_area', 'speaker')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">মাসের ভিজিট ও বুকিং রিপোর্ট</h1>
<p class="mt-1 text-stone-600">{{ $speaker->name }} · {{ $stats['month_label'] ?? $stats['month']->format('F Y') }}</p>
@include('speaker.partials.profile-selector')
@if(! $stats['is_premium'])
    <p class="mt-3 rounded-md border border-amber-200 bg-amber-100 px-4 py-3 text-sm text-amber-900">মাসের রিপোর্ট প্রিমিয়াম সুবিধা হিসেবে দেওয়া হয় — তবে এই মাসের সংখ্যাগুলো এখানে দেখা যাচ্ছে। রিপোর্ট আলাদা করে সংরক্ষণ করা হয় না; যেকোনো মাস বেছে নিলে সেই মাসের সংখ্যা বুকিং রেকর্ড থেকে হিসাব করে দেখানো হয়।</p>
@endif

<form method="GET" action="{{ route('speaker.premium.report') }}" class="mt-4 flex max-w-sm gap-2">
    <input type="month" name="month" value="{{ $stats['month']->format('Y-m') }}" class="rounded-md border border-line px-3 py-2">
    <button type="submit" class="btn-outline btn-sm">দেখুন</button>
</form>

<div class="mt-5 rounded-lg border border-line bg-white p-4">
    <p class="text-2xl font-bold">{{ $stats['views'] }}</p>
    <p class="text-sm text-stone-600">সর্বমোট প্রোফাইল ভিজিট (সব সময়ের — মাস অনুযায়ী ভিজিটের হিসাব রাখা হয় না, তাই এটি নিচের মাসের সংখ্যার অংশ নয়)</p>
</div>

<h2 class="mt-6 font-semibold text-emerald-900">এই মাসের বুকিং (অনুষ্ঠানের তারিখ অনুযায়ী)</h2>
<div class="mt-3 grid gap-4 sm:grid-cols-3 lg:grid-cols-7">
    <div class="rounded-lg border border-line bg-white p-4"><p class="text-2xl font-bold">{{ $stats['total'] }}</p><p class="text-sm text-stone-600">মোট বুকিং</p></div>
    <div class="rounded-lg border border-line bg-white p-4"><p class="text-2xl font-bold">{{ $stats['requested'] }}</p><p class="text-sm text-stone-600">অনুরোধ অপেক্ষমাণ</p></div>
    <div class="rounded-lg border border-line bg-white p-4"><p class="text-2xl font-bold">{{ $stats['confirmed'] }}</p><p class="text-sm text-stone-600">নিশ্চিত</p></div>
    <div class="rounded-lg border border-line bg-white p-4"><p class="text-2xl font-bold">{{ $stats['completed'] }}</p><p class="text-sm text-stone-600">সম্পন্ন</p></div>
    <div class="rounded-lg border border-line bg-white p-4"><p class="text-2xl font-bold">{{ $stats['cancelled'] }}</p><p class="text-sm text-stone-600">বাতিল</p></div>
    <div class="rounded-lg border border-line bg-white p-4"><p class="text-2xl font-bold">{{ $stats['expired'] }}</p><p class="text-sm text-stone-600">সময় শেষ</p></div>
    <div class="rounded-lg border border-line bg-white p-4"><p class="text-2xl font-bold">৳{{ number_format($stats['approved_payments']) }}</p><p class="text-sm text-stone-600">অনুমোদিত অগ্রিম</p></div>
</div>
<p class="mt-2 text-sm text-stone-600">অনুমোদিত অগ্রিমের হিসাব এই মাসে অনুষ্ঠিত বুকিংগুলোর সঙ্গে যুক্ত পেমেন্ট অনুযায়ী — পেমেন্ট যে মাসে করা হয়েছে সেই মাস অনুযায়ী নয়।</p>

<section class="mt-6 rounded-lg border border-line bg-white p-5">
    <h2 class="font-semibold text-emerald-900">এই মাসের বুকিং</h2>
    <ul class="mt-3 space-y-2 text-sm">
        @forelse($bookings as $booking)
            <li class="flex min-w-0 justify-between gap-2 border-b border-line pb-2"><span class="min-w-0 break-words">{{ $booking->date->format('d M Y') }} · {{ $booking->district ?? '—' }} · {{ $booking->event_type ?? '' }}</span><span class="shrink-0">{{ __('ui.status.'.$booking->status) }}</span></li>
        @empty
            <li class="text-stone-500">এই মাসে কোনো বুকিং নেই।</li>
        @endforelse
    </ul>
    @if($stats['total'] > $bookings->count())
        <p class="mt-3 text-sm text-stone-600">এই মাসে মোট {{ $stats['total'] }}টি বুকিং — তালিকায় প্রথম {{ $bookings->count() }}টি দেখানো হচ্ছে। উপরের সংখ্যাগুলো সব বুকিং নিয়েই হিসাব করা।</p>
    @endif
</section>
@endsection

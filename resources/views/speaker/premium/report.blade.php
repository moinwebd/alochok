@extends('layouts.dashboard')

@section('title', 'মাসের রিপোর্ট | আলোচক')
@section('page_title', 'মাসের রিপোর্ট')
@section('dashboard_area', 'speaker')
@section('content')
<x-speaker.page-header
    title="মাসের ভিজিট ও বুকিং রিপোর্ট"
    subtitle="{{ $speaker->name }} · {{ $stats['month_label'] ?? $stats['month']->format('F Y') }}" />

@include('speaker.partials.profile-selector', ['selectorAction' => route('speaker.premium.report')])
@if(! $stats['is_premium'])
    <p class="speaker-alert mt-4 text-sm">মাসের রিপোর্ট প্রিমিয়াম সুবিধা হিসেবে দেওয়া হয় — তবে এই মাসের সংখ্যাগুলো এখানে দেখা যাচ্ছে। রিপোর্ট আলাদা করে সংরক্ষণ করা হয় না; যেকোনো মাস বেছে নিলে সেই মাসের সংখ্যা বুকিং রেকর্ড থেকে হিসাব করে দেখানো হয়।</p>
@endif

<form method="GET" action="{{ route('speaker.premium.report') }}" class="speaker-section mt-6 flex max-w-md flex-wrap items-end gap-3">
    <div class="min-w-44 flex-1">
        <label for="report-month" class="speaker-label">মাস বেছে নিন</label>
        <input id="report-month" type="month" name="month" value="{{ $stats['month']->format('Y-m') }}" class="speaker-input">
    </div>
    <button type="submit" class="btn-primary">দেখুন</button>
</form>

<div class="speaker-section mt-6">
    <p class="text-2xl font-bold">{{ $stats['views'] }}</p>
    <p class="text-sm text-stone-600">সর্বমোট প্রোফাইল ভিজিট (সব সময়ের — মাস অনুযায়ী ভিজিটের হিসাব রাখা হয় না, তাই এটি নিচের মাসের সংখ্যার অংশ নয়)</p>
</div>

<h2 class="speaker-section-title mt-8">এই মাসের বুকিং <span class="text-sm font-semibold text-stone-500">(অনুষ্ঠানের তারিখ অনুযায়ী)</span></h2>
<div class="mt-3 grid gap-4 sm:grid-cols-3 lg:grid-cols-7">
    <div class="speaker-row"><p class="text-2xl font-bold">{{ $stats['total'] }}</p><p class="text-sm text-stone-600">মোট বুকিং</p></div>
    <div class="speaker-row"><p class="text-2xl font-bold">{{ $stats['requested'] }}</p><p class="text-sm text-stone-600">অনুরোধ অপেক্ষমাণ</p></div>
    <div class="speaker-row"><p class="text-2xl font-bold">{{ $stats['confirmed'] }}</p><p class="text-sm text-stone-600">নিশ্চিত</p></div>
    <div class="speaker-row"><p class="text-2xl font-bold">{{ $stats['completed'] }}</p><p class="text-sm text-stone-600">সম্পন্ন</p></div>
    <div class="speaker-row"><p class="text-2xl font-bold">{{ $stats['cancelled'] }}</p><p class="text-sm text-stone-600">বাতিল</p></div>
    <div class="speaker-row"><p class="text-2xl font-bold">{{ $stats['expired'] }}</p><p class="text-sm text-stone-600">সময় শেষ</p></div>
    <div class="speaker-row"><p class="text-2xl font-bold">৳{{ number_format($stats['approved_payments']) }}</p><p class="text-sm text-stone-600">অনুমোদিত অগ্রিম</p></div>
</div>
<p class="mt-2 text-sm text-stone-600">অনুমোদিত অগ্রিমের হিসাব এই মাসে অনুষ্ঠিত বুকিংগুলোর সঙ্গে যুক্ত পেমেন্ট অনুযায়ী — পেমেন্ট যে মাসে করা হয়েছে সেই মাস অনুযায়ী নয়।</p>

<section class="speaker-section mt-6" aria-labelledby="report-bookings-title">
    <h2 id="report-bookings-title" class="speaker-section-title">এই মাসের বুকিং</h2>
    <ul class="mt-3 space-y-2 text-sm">
        @forelse($bookings as $booking)
            <li class="flex min-w-0 justify-between gap-2 border-b border-line pb-2"><span class="min-w-0 break-words">{{ $booking->date->format('d M Y') }} · {{ $booking->district ?? '—' }} · {{ $booking->event_type ?? '' }}</span><span class="shrink-0">{{ __('ui.status.'.$booking->status) }}</span></li>
        @empty
            <li class="speaker-empty">এই মাসে কোনো বুকিং নেই।</li>
        @endforelse
    </ul>
    @if($stats['total'] > $bookings->count())
        <p class="mt-3 text-sm text-stone-600">এই মাসে মোট {{ $stats['total'] }}টি বুকিং — তালিকায় প্রথম {{ $bookings->count() }}টি দেখানো হচ্ছে। উপরের সংখ্যাগুলো সব বুকিং নিয়েই হিসাব করা।</p>
    @endif
</section>
@endsection

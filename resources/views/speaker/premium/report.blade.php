@extends('layouts.dashboard')

@section('title', 'মাসের রিপোর্ট | আলোচক')
@section('page_title', 'মাসের রিপোর্ট')
@section('dashboard_area', 'speaker')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">মাসের ভিজিট ও বুকিং রিপোর্ট</h1>
<p class="mt-1 text-stone-600">{{ $speaker->name }} · {{ $stats['month']->format('F Y') }}</p>
@if(! $stats['is_premium'])
    <p class="mt-3 rounded-md border border-amber-200 bg-amber-100 px-4 py-3 text-sm text-amber-900">মাসের রিপোর্ট প্রিমিয়াম সুবিধা — তবে এই মাসের সংখ্যাগুলো এখানে দেখা যাচ্ছে। প্রিমিয়াম নিলে প্রতি মাসের রিপোর্ট সংরক্ষিত থাকবে।</p>
@endif

<form method="GET" action="{{ route('speaker.premium.report') }}" class="mt-4 flex max-w-sm gap-2">
    <input type="month" name="month" value="{{ $stats['month']->format('Y-m') }}" class="rounded-md border border-line px-3 py-2">
    <button type="submit" class="btn-outline btn-sm">দেখুন</button>
</form>

<div class="mt-5 grid gap-4 sm:grid-cols-3 lg:grid-cols-6">
    <div class="rounded-lg border border-line bg-white p-4"><p class="text-2xl font-bold">{{ $stats['views'] }}</p><p class="text-sm text-stone-600">মোট প্রোফাইল ভিজিট</p></div>
    <div class="rounded-lg border border-line bg-white p-4"><p class="text-2xl font-bold">{{ $stats['total'] }}</p><p class="text-sm text-stone-600">মোট বুকিং</p></div>
    <div class="rounded-lg border border-line bg-white p-4"><p class="text-2xl font-bold">{{ $stats['confirmed'] }}</p><p class="text-sm text-stone-600">নিশ্চিত</p></div>
    <div class="rounded-lg border border-line bg-white p-4"><p class="text-2xl font-bold">{{ $stats['completed'] }}</p><p class="text-sm text-stone-600">সম্পন্ন</p></div>
    <div class="rounded-lg border border-line bg-white p-4"><p class="text-2xl font-bold">{{ $stats['cancelled'] }}</p><p class="text-sm text-stone-600">বাতিল</p></div>
    <div class="rounded-lg border border-line bg-white p-4"><p class="text-2xl font-bold">৳{{ number_format($stats['approved_payments']) }}</p><p class="text-sm text-stone-600">অনুমোদিত অগ্রিম</p></div>
</div>

<section class="mt-6 rounded-lg border border-line bg-white p-5">
    <h2 class="font-semibold text-emerald-900">এই মাসের বুকিং</h2>
    <ul class="mt-3 space-y-2 text-sm">
        @forelse($bookings as $booking)
            <li class="flex justify-between gap-2 border-b border-line pb-2"><span>{{ $booking->date->format('d M Y') }} · {{ $booking->district ?? '—' }} · {{ $booking->event_type ?? '' }}</span><span>{{ $booking->status }}</span></li>
        @empty
            <li class="text-stone-500">এই মাসে কোনো বুকিং নেই।</li>
        @endforelse
    </ul>
</section>
@endsection

@extends('layouts.app')

@section('title', 'বক্তা ড্যাশবোর্ড | আলোচক')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">বক্তা ড্যাশবোর্ড</h1>
<p class="mt-1 text-stone-600">{{ $speaker->name }} @if($speaker->verified) · যাচাইকৃত @else · যাচাই হয়নি — <a href="{{ route('applications.create') }}" class="text-emerald-800 underline">আবেদন করুন</a> @endif</p>

<div class="mt-4 flex flex-wrap gap-2">
    <a href="{{ route('speaker.profile.edit') }}" class="btn-outline btn-sm">প্রোফাইল সম্পাদনা</a>
    <a href="{{ route('speaker.import') }}" class="btn-outline btn-sm">পুরোনো শিডিউল তুলুন</a>
    <a href="{{ route('chat.index') }}" class="btn-outline btn-sm">চ্যাট</a>
    @if($speaker->status === 'published')
        <a href="{{ route('speakers.show', $speaker->slug) }}" class="btn-outline btn-sm">পাবলিক প্রোফাইল দেখুন</a>
    @endif
</div>

@if($requests->isNotEmpty())
<section class="mt-6 rounded-lg border border-amber-200 bg-amber-100 p-5">
    <h2 class="font-semibold text-amber-900">অপেক্ষমাণ বুকিং অনুরোধ ({{ $requests->count() }}টি)</h2>
    <p class="text-sm text-amber-900">৭২ ঘণ্টার মধ্যে সাড়া দিন — নইলে তারিখটি নিজে থেকে ছেড়ে দেওয়া হবে।</p>
    <ul class="mt-3 space-y-2">
        @foreach($requests as $booking)
            <li class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-amber-200 bg-white p-3 text-sm">
                <span><strong>{{ $booking->date->format('d M Y') }}</strong> · {{ $booking->district ?? '—' }} · {{ $booking->event_type ?? '' }} · আয়োজক: {{ $booking->organiser->name }}</span>
                <span class="flex gap-2">
                    <form method="POST" action="{{ route('speaker.bookings.confirm', $booking) }}">@csrf<button type="submit" class="btn-primary btn-sm">নিশ্চিত করুন</button></form>
                    <a href="{{ route('bookings.show', $booking) }}" class="btn-outline btn-sm">বিস্তারিত</a>
                </span>
            </li>
        @endforeach
    </ul>
</section>
@endif

<section class="mt-6">
    <h2 class="text-xl font-bold text-emerald-950">আমার ক্যালেন্ডার</h2>
    <div class="mt-3">@include('partials.calendar', ['month' => $month, 'slots' => $slots, 'speaker' => $speaker, 'linkBooking' => false])</div>
    <form method="POST" action="{{ route('speaker.block') }}" class="mt-3 flex max-w-xl flex-wrap items-end gap-2 rounded-lg border border-line bg-white p-4">
        @csrf
        <div>
            <label for="block-date" class="text-sm font-semibold">তারিখ</label>
            <input id="block-date" type="date" name="date" required class="mt-1 rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="blocked" class="text-sm font-semibold">অবস্থা</label>
            <select id="blocked" name="blocked" class="mt-1 rounded-md border border-line px-3 py-2">
                <option value="1">বন্ধ করুন (ছুটি/সফর)</option>
                <option value="0">আবার ফাঁকা করুন</option>
            </select>
        </div>
        <button type="submit" class="btn-outline">সংরক্ষণ</button>
    </form>
</section>

@if($upcoming->isNotEmpty())
<section class="mt-6">
    <h2 class="text-xl font-bold text-emerald-950">আসন্ন নিশ্চিত বুকিং</h2>
    <ul class="mt-3 space-y-2">
        @foreach($upcoming as $booking)
            <li class="rounded-lg border border-line bg-white p-4 text-sm">
                <strong>{{ $booking->date->format('d M Y') }}</strong> · {{ $booking->district ?? '—' }} · {{ $booking->venue ?? '' }} · {{ $booking->event_type ?? '' }}
                <a href="{{ route('bookings.show', $booking) }}" class="ml-2 text-emerald-800 underline">বিস্তারিত</a>
            </li>
        @endforeach
    </ul>
</section>
@endif
@endsection

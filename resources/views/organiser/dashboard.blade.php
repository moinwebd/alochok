@extends('layouts.app')

@section('title', 'আয়োজক ড্যাশবোর্ড | আলোচক')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">আমার বুকিং</h1>
<p class="mt-1 text-stone-600"><a href="{{ route('speakers.index') }}" class="text-emerald-800 underline">বক্তা খুঁজুন</a> · <a href="{{ route('chat.index') }}" class="text-emerald-800 underline">চ্যাট দেখুন</a></p>

@if($bookings->isEmpty())
    <p class="mt-6 rounded-lg border border-line bg-white p-6 text-stone-600">এখনো কোনো বুকিং নেই।</p>
@else
    <ul class="mt-5 space-y-3">
        @foreach($bookings as $booking)
            <li class="rounded-lg border border-line bg-white p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="font-semibold"><a href="{{ route('speakers.show', $booking->speaker->slug) }}" class="hover:underline">{{ $booking->speaker->name }}</a> · {{ $booking->date->format('d M Y') }}</p>
                        <p class="text-sm text-stone-600">{{ $booking->district ?? '—' }} · {{ $booking->event_type ?? '' }} · অবস্থা: {{ __('ui.status.'.$booking->status) }}</p>
                        @if($booking->status === 'confirmed' && $booking->meeting_link)
                            <p class="text-sm">মিটিং লিংক: <a href="{{ $booking->meeting_link }}" target="_blank" rel="noopener" class="text-emerald-800 underline">{{ $booking->meeting_link }}</a></p>
                        @endif
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('bookings.show', $booking) }}" class="btn-outline btn-sm">বিস্তারিত</a>
                        @if(in_array($booking->status, ['requested', 'confirmed']))
                            <form method="POST" action="{{ route('bookings.cancel', $booking) }}" data-confirm="বুকিংটি বাতিল করতে চান?">@csrf<button type="submit" class="btn-outline-danger btn-sm">বাতিল</button></form>
                        @endif
                    </div>
                </div>
            </li>
        @endforeach
    </ul>
    <div class="mt-4">{{ $bookings->links() }}</div>
@endif

@if($waitlist->isNotEmpty())
    <h2 class="mt-8 text-xl font-bold text-emerald-950">অপেক্ষমাণ তালিকা</h2>
    <ul class="mt-3 space-y-2">
        @foreach($waitlist as $entry)
            <li class="rounded-lg border border-line bg-white p-4 text-sm">
                <strong>{{ $entry->speaker->name }}</strong> · {{ $entry->date->format('d M Y') }} · অবস্থা: {{ __('ui.status.'.$entry->status) }}
                @if($entry->status === 'offered')
                    <form method="POST" action="{{ route('waitlist.accept', $entry) }}" class="mt-2 inline">@csrf<button type="submit" class="btn-primary btn-sm">সুযোগটি নিন — বুকিং অনুরোধ পাঠান</button></form>
                    <span class="text-stone-500">({{ $entry->offered_expires_at?->format('d M Y H:i') }} পর্যন্ত)</span>
                @endif
            </li>
        @endforeach
    </ul>
@endif
@endsection

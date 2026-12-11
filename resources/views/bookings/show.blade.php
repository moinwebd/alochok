@extends('layouts.app')

@section('title', 'বুকিং | আলোচক')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">বুকিং — {{ $booking->date->format('d M Y') }}</h1>
<div class="mt-4 max-w-2xl rounded-lg border border-line bg-white p-6">
    <dl class="space-y-2 text-sm">
        <div class="flex justify-between"><dt class="text-stone-500">বক্তা</dt><dd class="font-semibold"><a href="{{ route('speakers.show', $booking->speaker->slug) }}" class="hover:underline">{{ $booking->speaker->name }}</a></dd></div>
        <div class="flex justify-between"><dt class="text-stone-500">আয়োজক</dt><dd>{{ $booking->organiser->name }}</dd></div>
        <div class="flex justify-between"><dt class="text-stone-500">অবস্থা</dt><dd>{{ __('ui.status.'.$booking->status) }}</dd></div>
        <div class="flex justify-between"><dt class="text-stone-500">অনুষ্ঠানের ধরন</dt><dd>{{ $booking->event_type ?? '—' }}</dd></div>
        <div class="flex justify-between"><dt class="text-stone-500">জেলা</dt><dd>{{ $booking->district ?? '—' }}</dd></div>
        <div class="flex justify-between"><dt class="text-stone-500">স্থান</dt><dd>{{ $booking->venue ?? '—' }}</dd></div>
        @if($booking->details)<div><dt class="text-stone-500">বিবরণ</dt><dd class="mt-1 whitespace-pre-line">{{ $booking->details }}</dd></div>@endif
        @if($booking->cancelled_reason)<div><dt class="text-stone-500">বাতিলের কারণ</dt><dd>{{ $booking->cancelled_reason }}</dd></div>@endif
        @if($booking->status === 'confirmed')
            <div class="flex justify-between"><dt class="text-stone-500">যোগাযোগের ফোন</dt><dd>{{ $booking->contact_phone ?? '—' }}</dd></div>
            <div class="flex justify-between"><dt class="text-stone-500">যোগাযোগের ইমেইল</dt><dd>{{ $booking->contact_email ?? '—' }}</dd></div>
            @if($booking->meeting_link)<div class="flex justify-between"><dt class="text-stone-500">মিটিং লিংক</dt><dd><a href="{{ $booking->meeting_link }}" target="_blank" rel="noopener" class="text-emerald-800 underline">{{ $booking->meeting_link }}</a></dd></div>@endif
        @endif
    </dl>
    <div class="mt-5 flex flex-wrap gap-2">
        @if($booking->chatThread)
            <a href="{{ route('chat.show', $booking->chatThread) }}" class="btn-primary btn-sm">চ্যাট খুলুন</a>
        @endif
        @if(in_array($booking->status, ['requested', 'confirmed']))
            <form method="POST" action="{{ route('bookings.cancel', $booking) }}" data-confirm="বুকিংটি বাতিল করতে চান?">@csrf<button type="submit" class="btn-outline-danger btn-sm">বুকিং বাতিল করুন</button></form>
        @endif
        <a href="{{ route('home') }}" class="btn-outline btn-sm">হোমপেজে ফিরুন</a>
    </div>
</div>
@endsection

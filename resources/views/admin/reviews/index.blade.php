@extends('layouts.dashboard')

@section('title', 'রিভিউ — অ্যাডমিন')
@section('page_title', 'রিভিউ')
@section('dashboard_area', 'admin')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">রিভিউ মডারেশন</h1>
<form method="GET" action="{{ route('admin.reviews.index') }}" class="mt-4 flex flex-wrap gap-2">
    <select name="status" class="rounded-md border border-line px-3 py-2">
        <option value="">সব অবস্থা (অপেক্ষমাণ আগে)</option>
        <option value="pending" @selected(($status ?? null) === 'pending')>{{ __('ui.status.pending') }}</option><option value="approved" @selected(($status ?? null) === 'approved')>{{ __('ui.status.approved') }}</option><option value="rejected" @selected(($status ?? null) === 'rejected')>{{ __('ui.status.rejected') }}</option>
    </select>
    <button type="submit" class="btn-outline btn-sm">ছাঁকুন</button>
</form>
<div class="mt-5 space-y-3">
    @forelse($reviews as $review)
        <div class="rounded-lg border border-line bg-white p-4">
            <p class="font-semibold"><a href="{{ route('admin.speakers.show', $review->speaker) }}" class="text-emerald-800 underline">{{ $review->speaker->name }}</a> · {{ $review->rating }} / ৫ · {{ $review->organiser->name }} · {{ __('ui.status.'.$review->status) }}</p>
            @if($review->body)<p class="mt-1 text-sm text-stone-700">{{ $review->body }}</p>@endif
            <p class="mt-1 text-xs text-stone-500">
                বুকিং: @if($review->booking)<a href="{{ route('bookings.show', $review->booking) }}" class="text-emerald-800 underline">{{ $review->booking->date->format('d M Y') }}</a>@else — @endif
                · সময়মতো: {{ $review->punctual === null ? '—' : ($review->punctual ? 'হ্যাঁ' : 'না') }}
                · যোগাযোগ: {{ $review->communication ? $review->communication.' / ৫' : '—' }}
                · সুপারিশ: {{ $review->would_recommend === null ? '—' : ($review->would_recommend ? 'হ্যাঁ' : 'না') }}
            </p>
            @if($review->rejection_reason)
                <p class="mt-1 text-sm text-stone-600">বাতিলের কারণ: {{ $review->rejection_reason }}</p>
            @endif
            @if($review->status === 'pending')
                <span class="mt-2 flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('admin.reviews.approve', $review) }}">@csrf<button class="btn-primary btn-sm">অনুমোদন</button></form>
                    <form method="POST" action="{{ route('admin.reviews.reject', $review) }}" class="flex gap-1">@csrf<input type="text" name="rejection_reason" placeholder="বাতিলের কারণ (আয়োজককে জানানো হবে)" class="rounded-md border border-line px-2 py-1 text-sm"><button class="btn-outline-danger btn-sm">বাতিল</button></form>
                </span>
            @endif
        </div>
    @empty
        <p class="rounded-lg border border-line bg-white p-6 text-stone-500">কোনো রিভিউ নেই।</p>
    @endforelse
</div>
<div class="mt-4">{{ $reviews->links() }}</div>
@endsection

@extends('layouts.dashboard')

@section('title', 'রিভিউ — অ্যাডমিন')
@section('page_title', 'রিভিউ')
@section('dashboard_area', 'admin')
@section('content')
<x-admin.page-header title="রিভিউ মডারেশন" subtitle="আয়োজকদের রিভিউ যাচাই করে অনুমোদন বা বাতিল করুন — অনুমোদিত রিভিউই বক্তার প্রোফাইলে প্রকাশিত হয়।" />

<form method="GET" action="{{ route('admin.reviews.index') }}" class="admin-filter-bar mt-6">
    <div class="w-full sm:w-72">
        <label class="admin-label">অবস্থা
            <select name="status" class="admin-input">
                <option value="">সব অবস্থা (অপেক্ষমাণ আগে)</option>
                <option value="pending" @selected(($status ?? null) === 'pending')>{{ __('ui.status.pending') }}</option>
                <option value="approved" @selected(($status ?? null) === 'approved')>{{ __('ui.status.approved') }}</option>
                <option value="rejected" @selected(($status ?? null) === 'rejected')>{{ __('ui.status.rejected') }}</option>
            </select>
        </label>
    </div>
    <button type="submit" class="btn-outline btn-sm">ছাঁকুন</button>
</form>

<div class="mt-5 space-y-3">
    @forelse($reviews as $review)
        <div class="admin-card-row">
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                <a href="{{ route('admin.speakers.show', $review->speaker) }}" class="font-semibold text-emerald-800 underline">{{ $review->speaker->name }}</a>
                <span aria-hidden="true">·</span>
                <span class="font-semibold">{{ $review->rating }} / ৫</span>
                <span aria-hidden="true">·</span>
                <span>{{ $review->organiser->name }}</span>
                <x-admin.status-badge :status="$review->status" />
            </div>
            @if($review->body)<p class="mt-2 leading-relaxed text-stone-700">{{ $review->body }}</p>@endif
            <p class="admin-meta mt-2">
                বুকিং: @if($review->booking)<a href="{{ route('bookings.show', $review->booking) }}" class="text-emerald-800 underline">{{ $review->booking->date->format('d M Y') }}</a>@else — @endif
                · সময়মতো: {{ $review->punctual === null ? '—' : ($review->punctual ? 'হ্যাঁ' : 'না') }}
                · যোগাযোগ: {{ $review->communication ? $review->communication.' / ৫' : '—' }}
                · সুপারিশ: {{ $review->would_recommend === null ? '—' : ($review->would_recommend ? 'হ্যাঁ' : 'না') }}
            </p>
            @if($review->rejection_reason)
                <p class="mt-2 text-stone-600">বাতিলের কারণ: {{ $review->rejection_reason }}</p>
            @endif
            @if($review->status === 'pending')
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('admin.reviews.approve', $review) }}">@csrf<button class="btn-primary btn-sm">অনুমোদন</button></form>
                    <form method="POST" action="{{ route('admin.reviews.reject', $review) }}" class="flex flex-wrap items-center gap-2">@csrf<input type="text" name="rejection_reason" aria-label="বাতিলের কারণ" placeholder="বাতিলের কারণ (আয়োজককে জানানো হবে)" class="admin-input mt-0 w-full sm:w-80"><button class="btn-outline-danger btn-sm">বাতিল</button></form>
                </div>
            @endif
        </div>
    @empty
        <p class="admin-empty-state">কোনো রিভিউ নেই।</p>
    @endforelse
</div>
<div class="mt-4">{{ $reviews->links() }}</div>
@endsection

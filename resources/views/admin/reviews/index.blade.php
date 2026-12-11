@extends('layouts.admin')

@section('title', 'রিভিউ — অ্যাডমিন')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">রিভিউ মডারেশন</h1>
<div class="mt-5 space-y-3">
    @forelse($reviews as $review)
        <div class="rounded-lg border border-line bg-white p-4">
            <p class="font-semibold">{{ $review->speaker->name }} · {{ $review->rating }} / ৫ · {{ $review->organiser->name }} · {{ __('ui.status.'.$review->status) }}</p>
            @if($review->body)<p class="mt-1 text-sm text-stone-700">{{ $review->body }}</p>@endif
            @if($review->status === 'pending')
                <span class="mt-2 flex gap-2">
                    <form method="POST" action="{{ route('admin.reviews.approve', $review) }}">@csrf<button class="btn-primary btn-sm">অনুমোদন</button></form>
                    <form method="POST" action="{{ route('admin.reviews.reject', $review) }}">@csrf<button class="btn-outline-danger btn-sm">বাতিল</button></form>
                </span>
            @endif
        </div>
    @empty
        <p class="rounded-lg border border-line bg-white p-6 text-stone-500">কোনো রিভিউ নেই।</p>
    @endforelse
</div>
<div class="mt-4">{{ $reviews->links() }}</div>
@endsection

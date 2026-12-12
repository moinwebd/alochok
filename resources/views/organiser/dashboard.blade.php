@extends('layouts.dashboard')

@section('title', 'আয়োজক ড্যাশবোর্ড | আলোচক')
@section('page_title', 'ড্যাশবোর্ড')
@section('dashboard_area', 'organiser')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">আমার বুকিং</h1>
<p class="mt-1 text-stone-600"><a href="{{ route('speakers.index') }}" class="text-emerald-800 underline">বক্তা খুঁজুন</a> · <a href="{{ route('chat.index') }}" class="text-emerald-800 underline">চ্যাট দেখুন</a></p>

@if($bookings->isEmpty())
    <p class="mt-6 rounded-lg border border-line bg-white p-6 text-stone-600">এখনো কোনো বুকিং নেই। বক্তার প্রোফাইল থেকে তারিখ বেছে বুকিং অনুরোধ পাঠান।</p>
@else
    <ul class="mt-5 space-y-3">
        @foreach($bookings as $booking)
            <li class="rounded-lg border border-line bg-white p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="flex flex-wrap items-center gap-2 font-semibold">@if($booking->speaker->status === 'published' && $booking->speaker->verified)<a href="{{ route('speakers.show', $booking->speaker->slug) }}" class="hover:underline">{{ $booking->speaker->name }}</a>@else{{ $booking->speaker->name }}@endif @if($booking->speaker->verified)<x-verified-badge :speaker="$booking->speaker" />@endif <span>· {{ $booking->date->format('d M Y') }}</span></p>
                        <p class="text-sm text-stone-600">{{ $booking->district ?? '—' }} · {{ $booking->event_type ?? '' }} · অবস্থা: {{ __('ui.status.'.$booking->status) }}</p>
                        @if($booking->status === 'requested' && $booking->hold_expires_at)
                            <p class="text-sm text-amber-800">বক্তার সাড়া দেওয়ার শেষ সময়: {{ $booking->hold_expires_at->format('d M Y H:i') }} ({{ $booking->hold_expires_at->diffForHumans() }}) — এর মধ্যে সাড়া না পেলে তারিখটি ছেড়ে দেওয়া হবে।</p>
                        @endif
                        @if($booking->payments->isNotEmpty())
                            @php $latestPayment = $booking->payments->sortByDesc('id')->first(); @endphp
                            <p class="text-sm text-stone-600">অগ্রিম পেমেন্ট: ৳{{ number_format($latestPayment->amount_bdt) }} · {{ $latestPayment->paymentMethodLabel() }} · {{ __('ui.payment.status_'.$latestPayment->status) }}@if($booking->payments->count() > 1) · মোট {{ $booking->payments->count() }}টি রেকর্ড@endif</p>
                            @if($booking->status === 'cancelled' && $booking->payments->contains(fn ($p) => $p->status === 'approved'))
                                <p class="text-sm font-semibold text-amber-800">{{ __('ui.payment.refund_decision_needed') }}</p>
                            @endif
                        @endif
                        @if($booking->status === 'confirmed' && $booking->meeting_link)
                            <p class="text-sm">মিটিং লিংক: <a href="{{ $booking->meeting_link }}" target="_blank" rel="noopener" class="text-emerald-800 underline">{{ $booking->meeting_link }}</a></p>
                        @endif
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('bookings.show', $booking) }}" class="btn-outline btn-sm">বিস্তারিত</a>
                        @if(in_array($booking->status, ['requested', 'confirmed']))
                            <form method="POST" action="{{ route('bookings.cancel', $booking) }}" data-confirm="বুকিংটি বাতিল করতে চান?" class="flex gap-1">@csrf<input type="text" name="reason" required placeholder="বাতিলের কারণ *" class="w-36 rounded-md border border-line px-2 py-1 text-sm"><button type="submit" class="btn-outline-danger btn-sm">বাতিল</button></form>
                        @endif
                    </div>
                </div>
                @if($booking->canBeReviewedBy(auth()->user()))
                    <form method="POST" action="{{ route('reviews.store', $booking->id) }}" class="mt-3 rounded-md border border-line bg-paper p-3">
                        @csrf
                        <p class="text-sm font-semibold">অনুষ্ঠান শেষ — আপনার অভিজ্ঞতা জানান</p>
                        <div class="mt-2 flex flex-wrap items-end gap-3">
                            <label class="text-sm">রেটিং *
                                <select name="rating" required class="mt-1 block rounded-md border border-line px-3 py-2">
                                    @for($i = 5; $i >= 1; $i--)<option value="{{ $i }}">{{ $i }} / ৫</option>@endfor
                                </select>
                            </label>
                            <label class="text-sm">{{ __('ui.review.communication') }}
                                <select name="communication" class="mt-1 block rounded-md border border-line px-3 py-2">
                                    <option value="">—</option>
                                    @for($i = 5; $i >= 1; $i--)<option value="{{ $i }}">{{ $i }} / ৫</option>@endfor
                                </select>
                            </label>
                            <label class="flex-1 text-sm">মন্তব্য
                                <input type="text" name="body" class="mt-1 w-full rounded-md border border-line px-3 py-2">
                            </label>
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="punctual" value="1"> {{ __('ui.review.punctual') }}</label>
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="would_recommend" value="1"> {{ __('ui.review.would_recommend') }}</label>
                            <button type="submit" class="btn-primary btn-sm">রিভিউ জমা দিন</button>
                        </div>
                    </form>
                @elseif($booking->review)
                    <p class="mt-2 text-sm text-stone-600">আপনার রিভিউ: {{ $booking->review->rating }} / ৫ · অবস্থা: {{ __('ui.status.'.$booking->review->status) }}</p>
                    <p class="mt-1 text-sm text-stone-600">{{ __('ui.review.status_'.$booking->review->status) }}</p>
                @endif
            </li>
        @endforeach
    </ul>
    <div class="mt-4">{{ $bookings->links() }}</div>
@endif

<h2 class="mt-8 text-xl font-bold text-emerald-950">অপেক্ষমাণ তালিকা</h2>
@if($waitlist->isEmpty())
    <p class="mt-3 rounded-lg border border-line bg-white p-4 text-sm text-stone-600">অপেক্ষমাণ তালিকায় কোনো তারিখ নেই। পছন্দের তারিখ বুকড থাকলে বক্তার প্রোফাইল থেকে অপেক্ষমাণ তালিকায় নাম রাখতে পারবেন।</p>
@else
    <ul class="mt-3 space-y-2">
        @foreach($waitlist as $entry)
            <li class="rounded-lg border border-line bg-white p-4 text-sm">
                <strong>{{ $entry->speaker->name }}</strong> · {{ $entry->date->format('d M Y') }} · অবস্থা: {{ __('ui.status.'.$entry->status) }}
                @if($entry->status === 'offered')
                    @if($entry->offered_expires_at?->isFuture())
                        <form method="POST" action="{{ route('waitlist.accept', $entry) }}" class="mt-2 inline">@csrf<button type="submit" class="btn-primary btn-sm">সুযোগটি নিন — বুকিং অনুরোধ পাঠান</button></form>
                        <span class="text-stone-500">({{ $entry->offered_expires_at->format('d M Y H:i') }} পর্যন্ত তারিখটি আপনার জন্য ধরে রাখা হয়েছে)</span>
                    @else
                        <p class="mt-2 rounded-md border border-amber-200 bg-amber-100 px-3 py-2 text-amber-900">এই সুযোগটির মেয়াদ শেষ হয়ে গেছে ({{ $entry->offered_expires_at?->format('d M Y H:i') }}) — তারিখটি আর আপনার জন্য ধরে রাখা নেই। চাইলে আবার অপেক্ষমাণ তালিকায় নাম রাখুন।</p>
                        <button type="button" disabled class="btn-primary btn-sm mt-2 cursor-not-allowed opacity-50" aria-disabled="true">সুযোগটির মেয়াদ শেষ</button>
                    @endif
                @endif
                <form method="POST" action="{{ route('waitlist.leave', $entry) }}" data-confirm="অপেক্ষমাণ তালিকা থেকে নাম তুলতে চান?" class="mt-2 inline">@csrf<button type="submit" class="btn-outline btn-sm">তালিকা থেকে নাম তুলুন</button></form>
            </li>
        @endforeach
    </ul>
@endif

<h2 class="mt-8 text-xl font-bold text-emerald-950">আমার প্রশ্ন @if($questions->total() > 0)<span class="text-sm font-normal text-stone-500">(মোট {{ $questions->total() }}টি)</span>@endif</h2>
@if($questions->isEmpty())
    <p class="mt-3 rounded-lg border border-line bg-white p-4 text-sm text-stone-600">এখনো কোনো বক্তাকে প্রশ্ন করেননি। বক্তার প্রোফাইল থেকে প্রশ্ন করতে পারবেন।</p>
@else
    <ul class="mt-3 space-y-3">
        @foreach($questions as $question)
            <li class="rounded-lg border border-line bg-white p-4 text-sm">
                <p><strong>{{ $question->speaker->name }}</strong> · {{ $question->created_at->format('d M Y') }} · অবস্থা: {{ __('ui.status.'.$question->status) }}</p>
                <p class="mt-1">প্রশ্ন: {{ $question->question }}</p>
                @if($question->status === 'rejected')
                    <p class="mt-2 rounded-md border border-red-100 bg-red-50 p-3 text-red-800">প্রশ্নটি প্রকাশ করা হয়নি।@if($question->rejection_reason) কারণ: {{ $question->rejection_reason }}@endif</p>
                    <p class="mt-1 text-xs text-stone-500">বক্তার প্রোফাইলে এই প্রশ্নোত্তর দেখা যাবে না। চাইলে নতুন করে প্রশ্ন করতে পারেন।</p>
                @elseif($question->answer)
                    <p class="mt-2 rounded-md bg-paper p-3">উত্তর: {{ $question->answer }}</p>
                    @if($question->status !== 'published')<p class="mt-1 text-xs text-stone-500">উত্তরটি এখনো প্রকাশিত হয়নি — প্রকাশের জন্য বক্তার অনুমতি ও অ্যাডমিনের যাচাই লাগবে।</p>@endif
                @else
                    <p class="mt-1 text-stone-600">বক্তার উত্তরের অপেক্ষায়।</p>
                @endif
            </li>
        @endforeach
    </ul>
    <div class="mt-4">{{ $questions->links() }}</div>
@endif
@endsection

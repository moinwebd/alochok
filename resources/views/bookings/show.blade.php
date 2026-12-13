@extends('layouts.dashboard')

@section('title', 'বুকিং | আলোচক')
@section('page_title', 'বুকিং বিস্তারিত')
@section('dashboard_area', auth()->user()->isAdmin() ? 'admin' : (auth()->id() === $booking->organiser_id && ! (auth()->id() === $booking->speaker->user_id || auth()->id() === $booking->speaker->assistant_user_id) ? 'organiser' : 'speaker'))
@section('content')
@php
    // Commission is internal economics: the speaker themselves and
    // admins may see it; the organiser and the speaker's assistant
    // may not; payment records below are hidden from assistants too.
    $canSeeCommission = auth()->user()->isAdmin()
        || auth()->id() === $booking->speaker->user_id;
    // Payment records are owner/organiser/admin only (audit H7):
    // the assistant manages the booking, not the money.
    $canSeePayments = ! auth()->user()->assistsSpeaker($booking->speaker);
@endphp
<h1 class="text-3xl font-bold text-emerald-950">বুকিং — {{ $booking->date->format('d M Y') }}</h1>
<div class="mt-4 max-w-2xl rounded-lg border border-line bg-white p-6">
    <dl class="space-y-2 text-sm">
        <div class="flex justify-between gap-4"><dt class="shrink-0 text-stone-500">বক্তা</dt><dd class="flex min-w-0 flex-wrap items-center justify-end gap-2 font-semibold">@if($booking->speaker->status === 'published' && $booking->speaker->verified)<a href="{{ route('speakers.show', $booking->speaker->slug) }}" class="hover:underline">{{ $booking->speaker->name }}</a>@else{{ $booking->speaker->name }}@endif @if($booking->speaker->verified)<x-verified-badge :speaker="$booking->speaker" />@endif</dd></div>
        <div class="flex justify-between gap-4"><dt class="shrink-0 text-stone-500">আয়োজক</dt><dd class="min-w-0 break-words text-right">{{ $booking->organiser->name }}</dd></div>
        <div class="flex justify-between gap-4"><dt class="shrink-0 text-stone-500">অবস্থা</dt><dd class="min-w-0 break-words text-right">{{ __('ui.status.'.$booking->status) }}</dd></div>
        @if($booking->status === 'requested' && $booking->hold_expires_at)
            <div class="flex justify-between gap-4"><dt class="shrink-0 text-stone-500">সাড়া দেওয়ার শেষ সময়</dt><dd class="min-w-0 break-words text-right text-amber-800">{{ $booking->hold_expires_at->format('d M Y H:i') }} ({{ $booking->hold_expires_at->diffForHumans() }})</dd></div>
        @endif
        <div class="flex justify-between gap-4"><dt class="shrink-0 text-stone-500">অনুষ্ঠানের ধরন</dt><dd class="min-w-0 break-words text-right">{{ $booking->event_type ?? '—' }}</dd></div>
        <div class="flex justify-between gap-4"><dt class="shrink-0 text-stone-500">জেলা</dt><dd class="min-w-0 break-words text-right">{{ $booking->district ?? '—' }}</dd></div>
        <div class="flex justify-between gap-4"><dt class="shrink-0 text-stone-500">স্থান</dt><dd class="min-w-0 break-words text-right">{{ $booking->venue ?? '—' }}</dd></div>
        @if($booking->details)<div><dt class="shrink-0 text-stone-500">বিবরণ</dt><dd class="mt-1 whitespace-pre-line">{{ $booking->details }}</dd></div>@endif
        @if($booking->cancelled_reason)<div><dt class="shrink-0 text-stone-500">বাতিলের কারণ</dt><dd class="min-w-0 break-words text-right">{{ $booking->cancelled_reason }}</dd></div>@endif
        @if($booking->status === 'confirmed')
            <div class="flex justify-between gap-4"><dt class="shrink-0 text-stone-500">যোগাযোগের ফোন</dt><dd class="min-w-0 break-words text-right">{{ $booking->contact_phone ?? '—' }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="shrink-0 text-stone-500">যোগাযোগের ইমেইল</dt><dd class="min-w-0 break-words text-right">{{ $booking->contact_email ?? '—' }}</dd></div>
            @if($booking->meeting_link)<div class="flex justify-between gap-4"><dt class="shrink-0 text-stone-500">মিটিং লিংক</dt><dd class="min-w-0 text-right"><a href="{{ $booking->meeting_link }}" target="_blank" rel="noopener" class="break-all text-emerald-800 underline">{{ $booking->meeting_link }}</a></dd></div>@endif
        @endif
        @if($canSeeCommission && $booking->commission_percent !== null)
            <div class="flex justify-between gap-4"><dt class="shrink-0 text-stone-500">কমিশন (খসড়া)</dt><dd class="min-w-0 break-words text-right">{{ $booking->commission_percent }}%</dd></div>
        @endif
    </dl>

    @if($booking->status === 'confirmed' && auth()->user()->managesSpeaker($booking->speaker))
        <form method="POST" action="{{ route('speaker.bookings.meeting_link', $booking) }}" class="mt-5 rounded-md border border-line bg-paper p-4">
            @csrf
            <label for="meeting_link" class="text-sm font-semibold">অনলাইন অনুষ্ঠানের মিটিং লিংক (যেমন Google Meet)</label>
            <div class="mt-2 flex gap-2">
                <input id="meeting_link" type="url" name="meeting_link" value="{{ old('meeting_link', $booking->meeting_link) }}" placeholder="https://meet.google.com/... (খালি রাখলে লিংক সরবে)" class="min-w-0 flex-1 rounded-md border border-line px-3 py-2">
                <button type="submit" class="btn-primary btn-sm">সংরক্ষণ করুন</button>
            </div>
            <p class="mt-1 text-xs text-stone-500">লিংকটি দেখতে পাবেন শুধু এই বুকিংয়ের আয়োজক ও আপনি — প্রকাশ্যে কখনো নয়।</p>
        </form>
    @endif

    <div class="mt-5 rounded-md border border-line bg-paper p-4">
        <h2 class="font-semibold text-emerald-900">অগ্রিম ও ফেরতের নিয়ম</h2>
        <ul class="mt-2 space-y-1 text-sm text-stone-700">
            @foreach(\App\Models\Booking::paymentRules() as $rule)
                <li>• {{ $rule }}</li>
            @endforeach
        </ul>
    </div>

    @if($canSeePayments && $booking->payments->isNotEmpty())
        <div class="mt-5">
            <h2 class="font-semibold text-emerald-900">অগ্রিম পেমেন্টের রেকর্ড</h2>
            <ul class="mt-2 space-y-2 text-sm">
                @foreach($booking->payments as $payment)
                    <li class="min-w-0 break-words rounded-md border border-line bg-white p-3">
                        ৳{{ number_format($payment->amount_bdt) }} · {{ $payment->paymentMethodLabel() }} · TrxID: <span class="break-all">{{ $payment->trx_id }}</span> · অবস্থা: <strong>{{ __('ui.payment.status_'.$payment->status) }}</strong>
                        @if($canSeeCommission && $payment->commission_percent !== null) · কমিশন (খসড়া): {{ $payment->commission_percent }}% (৳{{ number_format($payment->commission_amount_bdt ?? 0) }}) @endif
                        @if($booking->status === 'cancelled' && $payment->status === 'approved')
                            <span class="mt-1 block rounded-md border border-amber-200 bg-amber-100 px-2 py-1 font-semibold text-amber-900">{{ __('ui.payment.refund_decision_needed') }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(in_array($booking->status, ['requested', 'confirmed']) && (auth()->id() === $booking->organiser_id || auth()->user()->isAdmin()))
        <form method="POST" action="{{ route('bookings.payment.store', $booking) }}" class="mt-5 rounded-md border border-line bg-white p-4">
            @csrf
            <h2 class="font-semibold text-emerald-900">অগ্রিম পেমেন্ট রেকর্ড করুন</h2>
            @if(config('payments.bkash_number') || config('payments.nagad_number'))
                <p class="mt-1 text-sm text-stone-700">টাকা পাঠান:
                    @if(config('payments.bkash_number')) বিকাশ <strong>{{ config('payments.bkash_number') }}</strong>@endif
                    @if(config('payments.nagad_number')) · নগদ <strong>{{ config('payments.nagad_number') }}</strong>@endif
                </p>
            @else
                <p class="mt-1 rounded-md border border-amber-200 bg-amber-100 px-3 py-2 text-sm text-amber-900">{{ __('ui.payment.no_method_configured') }}</p>
            @endif
            <p class="mt-1 text-xs text-stone-500">শুধু রেকর্ড — বিকাশ/নগদে টাকা পাঠানোর পর TrxID লিখুন। অ্যাডমিন যাচাই করে অনুমোদন করবেন।</p>
            @if(config('payments.bkash_number') || config('payments.nagad_number'))
            <div class="mt-2 grid gap-2 sm:grid-cols-3">
                <input type="number" name="amount_bdt" required min="1" placeholder="পরিমাণ (৳)" class="rounded-md border border-line px-3 py-2">
                <select name="payment_method" required class="rounded-md border border-line px-3 py-2">
                    <option value="">মাধ্যম</option>
                    @if(config('payments.bkash_number'))<option value="bkash">বিকাশ</option>@endif
                    @if(config('payments.nagad_number'))<option value="nagad">নগদ</option>@endif
                </select>
                <input type="text" name="trx_id" required placeholder="TrxID" class="rounded-md border border-line px-3 py-2">
            </div>
            <button type="submit" class="btn-outline btn-sm mt-3">রেকর্ড জমা দিন</button>
            @endif
        </form>
    @endif
    @if($booking->canBeReviewedBy(auth()->user()))
        <form method="POST" action="{{ route('reviews.store', $booking->id) }}" class="mt-5 rounded-md border border-line bg-paper p-4">
            @csrf
            <h2 class="font-semibold text-emerald-900">আপনার অভিজ্ঞতা জানান</h2>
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
    @elseif($booking->review && auth()->id() === $booking->organiser_id)
        <div class="mt-5 rounded-md border border-line bg-paper p-4">
            <h2 class="font-semibold text-emerald-900">আপনার রিভিউ: {{ $booking->review->rating }} / ৫ · {{ __('ui.status.'.$booking->review->status) }}</h2>
            <p class="mt-1 text-sm text-stone-700">{{ __('ui.review.status_'.$booking->review->status) }}</p>
        </div>
    @endif
    <div class="mt-5 flex flex-wrap gap-2">
        @if($booking->status === 'requested' && auth()->user()->isAdmin())
            <form method="POST" action="{{ route('admin.bookings.confirm', $booking) }}" data-confirm="বুকিংটি নিশ্চিত করবেন?">@csrf<button type="submit" class="btn-primary btn-sm">বুকিং নিশ্চিত করুন</button></form>
        @elseif($booking->status === 'requested' && (auth()->id() === $booking->speaker->user_id || auth()->id() === $booking->speaker->assistant_user_id))
            <form method="POST" action="{{ route('speaker.bookings.confirm', $booking) }}" data-confirm="বুকিংটি নিশ্চিত করবেন?">@csrf<button type="submit" class="btn-primary btn-sm">বুকিং নিশ্চিত করুন</button></form>
        @endif
        @if($booking->chatThread)
            <a href="{{ route('chat.show', $booking->chatThread) }}" class="btn-primary btn-sm">চ্যাট খুলুন</a>
        @endif
        @if(in_array($booking->status, ['requested', 'confirmed']))
            <form method="POST" action="{{ route('bookings.cancel', $booking) }}" data-confirm="বুকিংটি বাতিল করতে চান?" class="flex flex-wrap gap-1">@csrf<input type="text" name="reason" required placeholder="বাতিলের কারণ *" class="min-w-0 flex-1 rounded-md border border-line px-2 py-1 text-sm"><button type="submit" class="btn-outline-danger btn-sm">বুকিং বাতিল করুন</button></form>
        @endif
        @if(auth()->user()->isAdmin())
            <a href="{{ route('admin.bookings.index') }}" class="btn-outline btn-sm">অ্যাডমিন বুকিং তালিকায় ফিরুন</a>
        @elseif(auth()->id() === $booking->organiser_id && ! (auth()->id() === $booking->speaker->user_id || auth()->id() === $booking->speaker->assistant_user_id))
            <a href="{{ route('organiser.dashboard') }}" class="btn-outline btn-sm">আমার ড্যাশবোর্ডে ফিরুন</a>
        @else
            <a href="{{ route('speaker.dashboard') }}" class="btn-outline btn-sm">আমার ড্যাশবোর্ডে ফিরুন</a>
        @endif
        <a href="{{ route('home') }}" class="btn-outline btn-sm">হোমপেজে ফিরুন</a>
    </div>
</div>
@endsection

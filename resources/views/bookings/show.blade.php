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
        @if($booking->commission_percent !== null)
            <div class="flex justify-between"><dt class="text-stone-500">কমিশন (খসড়া)</dt><dd>{{ $booking->commission_percent }}%</dd></div>
        @endif
    </dl>

    @if($booking->status === 'confirmed' && auth()->user()->managesSpeaker($booking->speaker))
        <form method="POST" action="{{ route('speaker.bookings.meeting_link', $booking) }}" class="mt-5 rounded-md border border-line bg-paper p-4">
            @csrf
            <label for="meeting_link" class="text-sm font-semibold">অনলাইন অনুষ্ঠানের মিটিং লিংক (যেমন Google Meet)</label>
            <div class="mt-2 flex gap-2">
                <input id="meeting_link" type="url" name="meeting_link" required value="{{ old('meeting_link', $booking->meeting_link) }}" placeholder="https://meet.google.com/..." class="min-w-0 flex-1 rounded-md border border-line px-3 py-2">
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

    @if($booking->payments->isNotEmpty())
        <div class="mt-5">
            <h2 class="font-semibold text-emerald-900">অগ্রিম পেমেন্টের রেকর্ড</h2>
            <ul class="mt-2 space-y-2 text-sm">
                @foreach($booking->payments as $payment)
                    <li class="rounded-md border border-line bg-white p-3">
                        ৳{{ number_format($payment->amount_bdt) }} · {{ $payment->paymentMethodLabel() }} · TrxID: {{ $payment->trx_id }} · অবস্থা: <strong>{{ $payment->status }}</strong>
                        @if($payment->commission_percent !== null) · কমিশন (খসড়া): {{ $payment->commission_percent }}% (৳{{ number_format($payment->commission_amount_bdt ?? 0) }}) @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(in_array($booking->status, ['requested', 'confirmed']))
        <form method="POST" action="{{ route('bookings.payment.store', $booking) }}" class="mt-5 rounded-md border border-line bg-white p-4">
            @csrf
            <h2 class="font-semibold text-emerald-900">অগ্রিম পেমেন্ট রেকর্ড করুন</h2>
            <p class="mt-1 text-xs text-stone-500">শুধু রেকর্ড — বিকাশ/নগদে টাকা পাঠানোর পর TrxID লিখুন। অ্যাডমিন যাচাই করে অনুমোদন করবেন।</p>
            <div class="mt-2 grid gap-2 sm:grid-cols-3">
                <input type="number" name="amount_bdt" required min="1" placeholder="পরিমাণ (৳)" class="rounded-md border border-line px-3 py-2">
                <select name="payment_method" required class="rounded-md border border-line px-3 py-2">
                    <option value="">মাধ্যম</option>
                    <option value="bkash">বিকাশ</option>
                    <option value="nagad">নগদ</option>
                </select>
                <input type="text" name="trx_id" required placeholder="TrxID" class="rounded-md border border-line px-3 py-2">
            </div>
            <button type="submit" class="btn-outline btn-sm mt-3">রেকর্ড জমা দিন</button>
        </form>
    @endif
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

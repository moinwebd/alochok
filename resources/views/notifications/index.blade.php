@extends('layouts.dashboard')

@section('title', 'বিজ্ঞপ্তি | আলোচক')
@section('page_title', 'বিজ্ঞপ্তি')
@section('content')
@php
    $labels = [
        'booking_requested' => 'নতুন বুকিং অনুরোধ এসেছে',
        'booking_confirmed' => 'বুকিং নিশ্চিত হয়েছে',
        'booking_cancelled' => 'বুকিং বাতিল হয়েছে',
        'booking_hold_expired' => 'বুকিং অনুরোধের সময় শেষ',
        'waitlist_offered' => 'অপেক্ষমাণ তারিখ ফাঁকা হয়েছে — সুযোগ নিন',
        'chat_message' => 'নতুন চ্যাট বার্তা',
        'verification_approved' => 'আপনার প্রোফাইল যাচাই হয়েছে',
        'verification_rejected' => 'আপনার যাচাই আবেদন বাতিল হয়েছে',
        'reverify_due' => 'বার্ষিক পুনঃযাচাইয়ের সময় হয়েছে',
        'question_asked' => 'আপনাকে একটি প্রশ্ন করা হয়েছে',
        'question_answered' => 'আপনার প্রশ্নের উত্তর এসেছে',
        'question_published' => 'আপনার প্রশ্নোত্তর প্রকাশিত হয়েছে',
        'question_rejected' => 'আপনার প্রশ্নটি প্রকাশ করা হয়নি',
        'premium_approved' => 'প্রিমিয়াম অনুমোদিত হয়েছে',
        'premium_rejected' => 'প্রিমিয়াম অনুরোধ বাতিল হয়েছে',
        'payment_approved' => 'অগ্রিম পেমেন্ট অনুমোদিত হয়েছে',
        'payment_rejected' => 'অগ্রিম পেমেন্টের রেকর্ড বাতিল হয়েছে',
        'payment_refunded' => 'অগ্রিম ফেরত দেওয়া হয়েছে',
        'review_approved' => 'আপনার রিভিউ প্রকাশিত হয়েছে',
        'review_rejected' => 'আপনার রিভিউ প্রকাশ করা হয়নি',
        'report_resolved' => 'আপনার রিপোর্ট নিষ্পত্তি হয়েছে',
        'report_dismissed' => 'আপনার রিপোর্ট যাচাই করা হয়েছে',
    ];
    $reminderLabels = [
        'confirmed' => 'বুকিং নিশ্চিত হয়েছে',
        '30d' => 'অনুষ্ঠানের ৩০ দিন বাকি',
        '7d' => 'অনুষ্ঠানের ৭ দিন বাকি',
        '1d' => 'আগামীকাল অনুষ্ঠান',
        'morning' => 'আজ অনুষ্ঠান',
    ];
@endphp
<h1 class="text-3xl font-bold text-emerald-950">বিজ্ঞপ্তি</h1>
<form method="POST" action="{{ route('notifications.read_all') }}" class="mt-3">@csrf<button type="submit" class="btn-outline btn-sm">সব পড়া হয়েছে চিহ্নিত করুন</button></form>
@if($notifications->isEmpty())
    <p class="mt-5 rounded-lg border border-line bg-white p-6 text-stone-600">কোনো বিজ্ঞপ্তি নেই।</p>
@else
    <ul class="mt-4 space-y-2">
        @foreach($notifications as $n)
            @php
                $d = $n->data ?? [];
                $type = $d['type'] ?? 'notification';
                $title = $d['title'] ?? ($type === 'reminder' ? ($reminderLabels[$d['kind'] ?? ''] ?? 'অনুষ্ঠানের রিমাইন্ডার') : ($labels[$type] ?? 'বিজ্ঞপ্তি'));
                $url = $d['url'] ?? null;
                if (! $url && ! empty($d['booking_id'])) $url = route('bookings.show', $d['booking_id']);
                if (! $url && ! empty($d['thread_id'])) $url = route('chat.show', $d['thread_id']);
                if (! $url && $type === 'waitlist_offered') $url = route('organiser.dashboard');
                if (! $url && str_starts_with($type, 'question_')) $url = $type === 'question_asked' ? route('speaker.dashboard') : route('organiser.dashboard');
                if (! $url && str_starts_with($type, 'verification_')) $url = route('speaker.dashboard');
            @endphp
            <li class="flex items-center justify-between gap-3 rounded-lg border border-line bg-white p-4 text-sm @if($n->read_at) opacity-60 @endif">
                <span>
                    <strong>{{ $title }}</strong>
                    @if(! empty($d['speaker'])) — {{ $d['speaker'] }}@endif
                    @if(! empty($d['date'])) · {{ $d['date'] }}@endif
                    @if(! empty($d['from'])) · {{ $d['from'] }}@endif
                    @if(! empty($d['excerpt']))<br><span class="text-stone-600">{{ $d['excerpt'] }}</span>@endif
                    @if(! empty($d['body']))<br><span class="text-stone-600">{{ $d['body'] }}</span>@endif
                    @if(! empty($d['reason']))<br><span class="text-stone-600">কারণ: {{ $d['reason'] }}</span>@endif
                    <br><span class="text-xs text-stone-500">{{ $n->created_at->diffForHumans() }}</span>
                    @if($url) <a href="{{ $url }}" class="ml-2 font-semibold text-emerald-800 underline">দেখুন</a>@endif
                </span>
                @if(! $n->read_at)
                    <form method="POST" action="{{ route('notifications.read', $n->id) }}">@csrf<button type="submit" class="btn-outline btn-sm">পড়া হয়েছে</button></form>
                @endif
            </li>
        @endforeach
    </ul>
    <div class="mt-4">{{ $notifications->links() }}</div>
@endif
@endsection

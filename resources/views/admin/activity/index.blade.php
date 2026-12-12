@extends('layouts.dashboard')

@section('title', 'কার্যক্রম লগ — অ্যাডমিন')
@section('page_title', 'কার্যক্রম লগ')
@section('dashboard_area', 'admin')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">কার্যক্রম লগ</h1>
@php
    $actionLabels = [
        'booking.requested' => 'বুকিং অনুরোধ', 'booking.confirmed' => 'বুকিং নিশ্চিত',
        'booking.cancelled' => 'বুকিং বাতিল', 'booking.completed' => 'বুকিং সম্পন্ন',
        'booking.hold_expired' => 'বুকিংয়ের ধরে-রাখা শেষ',
        'verification.approved' => 'যাচাই অনুমোদিত', 'verification.rejected' => 'যাচাই বাতিল',
        'verification.steps' => 'যাচাইয়ের ধাপ হালনাগাদ',
        'speaker.unpublished' => 'প্রোফাইল প্রকাশ থেকে সরানো', 'speaker.republished' => 'প্রোফাইল আবার প্রকাশ',
        'speaker.category' => 'ক্যাটাগরি বদল', 'speaker.assistant' => 'সহকারী বদল',
        'speaker.owner_linked' => 'মালিক যুক্ত', 'speaker.profile_updated' => 'প্রোফাইল হালনাগাদ',
        'prospect.status' => 'প্রার্থীর অবস্থা', 'prospect.converted' => 'প্রার্থী থেকে খসড়া বক্তা',
        'prospect.updated' => 'প্রার্থীর তথ্য হালনাগাদ',
        'premium.requested' => 'প্রিমিয়াম অনুরোধ', 'premium.approved' => 'প্রিমিয়াম অনুমোদিত',
        'premium.rejected' => 'প্রিমিয়াম বাতিল', 'premium.plan_updated' => 'প্রিমিয়াম প্ল্যান হালনাগাদ',
        'payment.approved' => 'পেমেন্ট অনুমোদিত', 'payment.rejected' => 'পেমেন্ট বাতিল',
        'payment.refunded' => 'পেমেন্ট ফেরত',
        'review.approved' => 'রিভিউ অনুমোদিত', 'review.rejected' => 'রিভিউ বাতিল',
        'report.resolved' => 'রিপোর্ট নিষ্পত্তি', 'report.dismissed' => 'রিপোর্ট খারিজ',
        'question.answered' => 'প্রশ্নের উত্তর', 'question.published' => 'প্রশ্নোত্তর প্রকাশ',
        'question.rejected' => 'প্রশ্ন বাতিল', 'question.to_blog' => 'প্রশ্নোত্তর ব্লগে',
        'blog.created' => 'লেখা তৈরি', 'blog.updated' => 'লেখা হালনাগাদ',
        'blog.deleted' => 'লেখা মুছে ফেলা', 'blog.category_created' => 'ব্লগ ক্যাটাগরি তৈরি',
        'schedule.imported' => 'শিডিউল তোলা', 'schedule.blocked' => 'দিন বন্ধ',
        'schedule.unblocked' => 'দিন ফাঁকা',
    ];
@endphp
<form method="GET" action="{{ route('admin.activity.index') }}" class="mt-4 flex flex-wrap gap-2">
    <select name="action" class="rounded-md border border-line px-3 py-2">
        <option value="">সব কাজ</option>
        @foreach($actions ?? [] as $actionName)
            <option value="{{ $actionName }}" @selected(($action ?? null) === $actionName)>{{ $actionLabels[$actionName] ?? $actionName }}</option>
        @endforeach
    </select>
    <input type="search" name="q" value="{{ $q ?? '' }}" placeholder="কাজের কোড খুঁজুন" class="rounded-md border border-line px-3 py-2">
    <button type="submit" class="btn-outline btn-sm">ছাঁকুন</button>
</form>
<div class="mt-5 overflow-x-auto rounded-lg border border-line bg-white">
    <table class="w-full text-left text-sm">
        <thead><tr class="border-b border-line"><th class="px-4 py-3">সময়</th><th class="px-4 py-3">ব্যবহারকারী</th><th class="px-4 py-3">কাজ</th><th class="px-4 py-3">বিষয়</th></tr></thead>
        <tbody>
            @forelse($logs as $log)
                <tr class="border-b border-line">
                    <td class="px-4 py-3">{{ $log->created_at->format('d M Y H:i') }}</td>
                    <td class="px-4 py-3">{{ $log->user?->name ?? 'সিস্টেম' }}</td>
                    <td class="px-4 py-3">{{ $actionLabels[$log->action] ?? $log->action }}<br><span class="text-xs text-stone-500">{{ $log->action }}</span></td>
                    <td class="px-4 py-3">{{ $log->subject_type ? class_basename($log->subject_type) : '—' }} #{{ $log->subject_id ?? '—' }}
                        @if($log->meta)<br><span class="text-xs text-stone-500">{{ collect($log->meta)->map(fn ($v, $k) => $k.': '.(is_scalar($v) ? $v : json_encode($v)))->implode(' · ') }}</span>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-6 text-center text-stone-500">কোনো লগ নেই।</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection

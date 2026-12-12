@extends('layouts.dashboard')

@section('title', 'কার্যক্রম লগ — অ্যাডমিন')
@section('page_title', 'কার্যক্রম লগ')
@section('dashboard_area', 'admin')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">কার্যক্রম লগ</h1>
<form method="GET" action="{{ route('admin.activity.index') }}" class="mt-4 flex flex-wrap gap-2">
    <select name="action" class="rounded-md border border-line px-3 py-2">
        <option value="">সব কাজ</option>
        @foreach($actions ?? [] as $actionName)
            <option value="{{ $actionName }}" @selected(($action ?? null) === $actionName)>{{ $actionLabels[$actionName] ?? $actionName }}</option>
        @endforeach
    </select>
    <input type="search" name="q" value="{{ $q ?? '' }}" placeholder="কাজ খুঁজুন (বাংলা বা কোড)" class="rounded-md border border-line px-3 py-2">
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
                    <td class="px-4 py-3">
                        @php
                            $subjectRoute = $log->subject ? match (class_basename($log->subject_type)) {
                                'Speaker' => route('admin.speakers.show', $log->subject_id),
                                'Booking' => route('bookings.show', $log->subject_id),
                                'Prospect' => route('admin.prospects.show', $log->subject_id),
                                'VerificationApplication' => route('admin.verification.show', $log->subject_id),
                                'BlogPost' => route('admin.blog.edit', $log->subject_id),
                                'PremiumRequest' => route('admin.premium.requests'),
                                'PremiumPlan' => route('admin.premium.plans'),
                                'BookingPayment' => route('admin.payments.index'),
                                'Report' => route('admin.reports.index'),
                                'Review' => route('admin.reviews.index'),
                                'Question' => route('admin.blog.index'),
                                'ContactMessage' => route('admin.contact.index'),
                                default => null,
                            } : null;
                            $subjectName = $log->subject?->name ?? $log->subject?->title ?? null;
                        @endphp
                        @if($subjectRoute)
                            <a href="{{ $subjectRoute }}" class="text-emerald-800 underline">{{ $subjectName ?? class_basename($log->subject_type).' #'.$log->subject_id }}</a>
                        @else
                            {{ $log->subject_type ? class_basename($log->subject_type) : '—' }} #{{ $log->subject_id ?? '—' }}
                        @endif
                        @if($log->meta)<br><span class="text-xs text-stone-500">{{ collect($log->meta)->map(fn ($v, $k) => ($metaLabels[$k] ?? $k).': '.(is_bool($v) ? ($v ? 'হ্যাঁ' : 'না') : (is_scalar($v) ? $v : json_encode($v))))->implode(' · ') }}</span>@endif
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

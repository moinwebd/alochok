@extends('layouts.dashboard')

@section('title', 'কার্যক্রম লগ — অ্যাডমিন')
@section('page_title', 'কার্যক্রম লগ')
@section('dashboard_area', 'admin')
@section('content')
<x-admin.page-header title="কার্যক্রম লগ" subtitle="সাইটে কে কখন কী করেছেন, তার রেকর্ড — কাজ অনুযায়ী ছাঁকুন বা খুঁজুন।" />

<form method="GET" action="{{ route('admin.activity.index') }}" class="admin-filter-bar mt-6">
    <div class="w-full sm:w-64">
        <label class="admin-label">কাজ
            <select name="action" class="admin-input">
                <option value="">সব কাজ</option>
                @foreach($actions ?? [] as $actionName)
                    <option value="{{ $actionName }}" @selected(($action ?? null) === $actionName)>{{ $actionLabels[$actionName] ?? $actionName }}</option>
                @endforeach
            </select>
        </label>
    </div>
    <div class="w-full sm:w-72">
        <label class="admin-label">খুঁজুন
            <input type="search" name="q" value="{{ $q ?? '' }}" placeholder="কাজ খুঁজুন (বাংলা বা কোড)" class="admin-input">
        </label>
    </div>
    <button type="submit" class="btn-outline btn-sm">ছাঁকুন</button>
</form>

<div class="admin-table-wrap mt-5">
    <table class="admin-table">
        <thead>
            <tr><th>সময়</th><th>ব্যবহারকারী</th><th>কাজ</th><th>বিষয়</th></tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
                <tr>
                    <td class="whitespace-nowrap">{{ $log->created_at->format('d M Y H:i') }}</td>
                    <td>{{ $log->user?->name ?? 'সিস্টেম' }}</td>
                    <td>{{ $actionLabels[$log->action] ?? $log->action }}<span class="admin-meta block">{{ $log->action }}</span></td>
                    <td>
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
                        @if($log->meta)<span class="admin-meta block">{{ collect($log->meta)->map(fn ($v, $k) => ($metaLabels[$k] ?? $k).': '.(is_bool($v) ? ($v ? 'হ্যাঁ' : 'না') : (is_scalar($v) ? $v : json_encode($v))))->implode(' · ') }}</span>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4"><p class="admin-empty-state">কোনো লগ নেই।</p></td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection

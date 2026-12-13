@extends('layouts.dashboard')

@section('title', 'রিপোর্ট — অ্যাডমিন')
@section('page_title', 'রিপোর্ট')
@section('dashboard_area', 'admin')
@section('content')
<x-admin.page-header title="রিপোর্ট" subtitle="বক্তার প্রোফাইল নিয়ে আসা অভিযোগ যাচাই করে নিষ্পত্তি বা খারিজ করুন।" />

<form method="GET" action="{{ route('admin.reports.index') }}" class="admin-filter-bar mt-6">
    <div class="w-full sm:w-72">
        <label class="admin-label">অবস্থা
            <select name="status" class="admin-input">
                <option value="">সব অবস্থা (অপেক্ষমাণ আগে)</option>
                <option value="pending" @selected(($status ?? null) === 'pending')>{{ __('ui.status.pending') }}</option>
                <option value="resolved" @selected(($status ?? null) === 'resolved')>{{ __('ui.status.resolved') }}</option>
                <option value="dismissed" @selected(($status ?? null) === 'dismissed')>{{ __('ui.status.dismissed') }}</option>
            </select>
        </label>
    </div>
    <button type="submit" class="btn-outline btn-sm">ছাঁকুন</button>
</form>

<div class="mt-5 space-y-3">
    @forelse($reports as $report)
        <div class="admin-card-row">
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                <span class="font-semibold">{{ $report->reason }}</span>
                <x-admin.status-badge :status="$report->status" />
            </div>
            @if($report->details)<p class="mt-2 leading-relaxed text-stone-700">{{ $report->details }}</p>@endif
            <p class="admin-meta mt-2">
                @if($report->reportable)
                    প্রোফাইল: <a href="{{ route('admin.speakers.show', $report->reportable) }}" class="font-semibold text-emerald-800 underline">{{ $report->reportable->name }}</a>
                @else
                    বিষয় #{{ $report->reportable_id }}
                @endif
                · রিপোর্টকারী: {{ $report->reporter?->name ?? 'অতিথি (লগইন ছাড়া)' }}@if($report->reporter) ({{ $report->reporter->email }})@endif
                · {{ $report->created_at->format('d M Y H:i') }}
            </p>
            @if($report->admin_notes)
                <p class="mt-2 text-stone-600">অ্যাডমিনের নোট (শুধু অ্যাডমিন দেখেন): {{ $report->admin_notes }}</p>
            @endif
            @if($report->status === 'pending')
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('admin.reports.resolve', $report) }}" class="flex flex-wrap items-center gap-2">@csrf<input type="text" name="admin_notes" aria-label="অ্যাডমিনের নোট" placeholder="অ্যাডমিনের নোট (ঐচ্ছিক)" class="admin-input mt-0 w-full sm:w-64"><button class="btn-primary btn-sm">নিষ্পত্তি</button></form>
                    <form method="POST" action="{{ route('admin.reports.dismiss', $report) }}" class="flex flex-wrap items-center gap-2">@csrf<input type="text" name="admin_notes" aria-label="অ্যাডমিনের নোট" placeholder="অ্যাডমিনের নোট (ঐচ্ছিক)" class="admin-input mt-0 w-full sm:w-64"><button class="btn-outline btn-sm">খারিজ</button></form>
                </div>
            @endif
        </div>
    @empty
        <p class="admin-empty-state">কোনো রিপোর্ট নেই।</p>
    @endforelse
</div>
<div class="mt-4">{{ $reports->links() }}</div>
@endsection

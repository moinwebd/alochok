@extends('layouts.dashboard')

@section('title', 'রিপোর্ট — অ্যাডমিন')
@section('page_title', 'রিপোর্ট')
@section('dashboard_area', 'admin')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">রিপোর্ট</h1>
<form method="GET" action="{{ route('admin.reports.index') }}" class="mt-4 flex flex-wrap gap-2">
    <select name="status" class="rounded-md border border-line px-3 py-2">
        <option value="">সব অবস্থা (অপেক্ষমাণ আগে)</option>
        <option value="pending" @selected(($status ?? null) === 'pending')>{{ __('ui.status.pending') }}</option><option value="resolved" @selected(($status ?? null) === 'resolved')>{{ __('ui.status.resolved') }}</option><option value="dismissed" @selected(($status ?? null) === 'dismissed')>{{ __('ui.status.dismissed') }}</option>
    </select>
    <button type="submit" class="btn-outline btn-sm">ছাঁকুন</button>
</form>
<div class="mt-5 space-y-3">
    @forelse($reports as $report)
        <div class="rounded-lg border border-line bg-white p-4">
            <p class="font-semibold">{{ $report->reason }} · {{ __('ui.status.'.$report->status) }}</p>
            @if($report->details)<p class="mt-1 text-sm text-stone-700">{{ $report->details }}</p>@endif
            <p class="mt-1 text-xs text-stone-500">
                @if($report->reportable)
                    প্রোফাইল: <a href="{{ route('admin.speakers.show', $report->reportable) }}" class="font-semibold text-emerald-800 underline">{{ $report->reportable->name }}</a>
                @else
                    বিষয় #{{ $report->reportable_id }}
                @endif
                · রিপোর্টকারী: {{ $report->reporter?->name ?? 'অতিথি (লগইন ছাড়া)' }}@if($report->reporter) ({{ $report->reporter->email }})@endif
                · {{ $report->created_at->format('d M Y H:i') }}
            </p>
            @if($report->admin_notes)
                <p class="mt-1 text-sm text-stone-600">অ্যাডমিনের নোট (শুধু অ্যাডমিন দেখেন): {{ $report->admin_notes }}</p>
            @endif
            @if($report->status === 'pending')
                <span class="mt-2 flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('admin.reports.resolve', $report) }}" class="flex gap-1">@csrf<input type="text" name="admin_notes" placeholder="অ্যাডমিনের নোট (ঐচ্ছিক)" class="rounded-md border border-line px-2 py-1 text-sm"><button class="btn-primary btn-sm">নিষ্পত্তি</button></form>
                    <form method="POST" action="{{ route('admin.reports.dismiss', $report) }}" class="flex gap-1">@csrf<input type="text" name="admin_notes" placeholder="অ্যাডমিনের নোট (ঐচ্ছিক)" class="rounded-md border border-line px-2 py-1 text-sm"><button class="btn-outline btn-sm">খারিজ</button></form>
                </span>
            @endif
        </div>
    @empty
        <p class="rounded-lg border border-line bg-white p-6 text-stone-500">কোনো রিপোর্ট নেই।</p>
    @endforelse
</div>
<div class="mt-4">{{ $reports->links() }}</div>
@endsection

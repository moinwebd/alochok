@extends('layouts.admin')

@section('title', 'রিপোর্ট — অ্যাডমিন')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">রিপোর্ট</h1>
<div class="mt-5 space-y-3">
    @forelse($reports as $report)
        <div class="rounded-lg border border-line bg-white p-4">
            <p class="font-semibold">{{ $report->reason }} · {{ __('ui.status.'.$report->status) }}</p>
            @if($report->details)<p class="mt-1 text-sm text-stone-700">{{ $report->details }}</p>@endif
            <p class="mt-1 text-xs text-stone-500">{{ $report->reportable_type }} #{{ $report->reportable_id }} · {{ $report->created_at->format('d M Y H:i') }}</p>
            @if($report->status === 'pending')
                <span class="mt-2 flex gap-2">
                    <form method="POST" action="{{ route('admin.reports.resolve', $report) }}">@csrf<button class="btn-primary btn-sm">নিষ্পত্তি</button></form>
                    <form method="POST" action="{{ route('admin.reports.dismiss', $report) }}">@csrf<button class="btn-outline btn-sm">খারিজ</button></form>
                </span>
            @endif
        </div>
    @empty
        <p class="rounded-lg border border-line bg-white p-6 text-stone-500">কোনো রিপোর্ট নেই।</p>
    @endforelse
</div>
<div class="mt-4">{{ $reports->links() }}</div>
@endsection

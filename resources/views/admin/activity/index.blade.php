@extends('layouts.admin')

@section('title', 'কার্যক্রম লগ — অ্যাডমিন')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">কার্যক্রম লগ</h1>
<div class="mt-5 overflow-x-auto rounded-lg border border-line bg-white">
    <table class="w-full text-left text-sm">
        <thead><tr class="border-b border-line"><th class="px-4 py-3">সময়</th><th class="px-4 py-3">ব্যবহারকারী</th><th class="px-4 py-3">কাজ</th><th class="px-4 py-3">বিষয়</th></tr></thead>
        <tbody>
            @forelse($logs as $log)
                <tr class="border-b border-line">
                    <td class="px-4 py-3">{{ $log->created_at->format('d M Y H:i') }}</td>
                    <td class="px-4 py-3">{{ $log->user?->name ?? 'সিস্টেম' }}</td>
                    <td class="px-4 py-3">{{ $log->action }}</td>
                    <td class="px-4 py-3">{{ $log->subject_type ?? '—' }} #{{ $log->subject_id ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-6 text-center text-stone-500">কোনো লগ নেই।</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection

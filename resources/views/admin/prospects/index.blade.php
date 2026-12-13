@extends('layouts.dashboard')

@section('title', 'প্রার্থী — অ্যাডমিন')
@section('page_title', 'প্রার্থী তালিকা')
@section('dashboard_area', 'admin')
@section('content')
<x-admin.page-header title="প্রার্থী পাইপলাইন"
    :subtitle="'মোট '.$counts->sum().' জন প্রার্থী — যাচাই শেষ না হলে কেউ যাচাইকৃত নন, কেউ পাবলিক নন। এই পাতা শুধু অ্যাডমিন দেখেন।'" />

<div class="mt-5 flex flex-wrap gap-2">
    <a href="{{ route('admin.prospects.index') }}" class="admin-chip {{ $status ? '' : 'admin-chip-active' }}">সবাই ({{ $counts->sum() }})</a>
    @foreach(\App\Models\Prospect::STATUSES as $key => $label)
        <a href="{{ route('admin.prospects.index', ['status' => $key]) }}" class="admin-chip {{ $status === $key ? 'admin-chip-active' : '' }}">{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
    @endforeach
</div>
<p class="admin-meta mt-3">যোগাযোগের রাস্তা: আছে {{ $routeCounts['found'] ?? 0 }} · আংশিক {{ $routeCounts['partial'] ?? 0 }} · পাওয়া যায়নি {{ $routeCounts['not_found'] ?? 0 }}@if(($routeCounts['not_found'] ?? 0) > 0) (এই {{ $routeCounts['not_found'] }} জনের জন্য মইনের সাহায্য লাগবে)@endif।</p>

<div class="admin-table-wrap mt-5">
    <table class="admin-table">
        <thead><tr><th>নাম</th><th>ভিত্তি</th><th>অবস্থা</th><th>চেকলিস্ট</th><th>রাস্তা</th><th></th></tr></thead>
        <tbody>
            @forelse($prospects as $prospect)
                <tr>
                    <td class="font-semibold">{{ $prospect->name }}</td>
                    <td>{{ $prospect->base_location ?? '—' }}</td>
                    <td><span class="admin-status-badge admin-status-{{ match($prospect->status) { 'verified' => 'green', 'contacted', 'verification_in_progress' => 'amber', 'rejected' => 'red', default => 'neutral' } }}">{{ $prospect->statusLabel() }}</span></td>
                    <td>{{ $prospect->checklistDoneCount() }} / ৬</td>
                    <td>{{ $prospect->contactRouteLabel() }}</td>
                    <td><a href="{{ route('admin.prospects.show', $prospect) }}" class="admin-row-action">দেখুন</a></td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="admin-empty-state">এই অবস্থায় কোনো প্রার্থী নেই।</div></td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $prospects->links() }}</div>
@endsection

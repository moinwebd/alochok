@extends('layouts.dashboard')

@section('title', 'প্রার্থী — অ্যাডমিন')
@section('page_title', 'প্রার্থী তালিকা')
@section('dashboard_area', 'admin')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">প্রার্থী পাইপলাইন</h1>
<p class="mt-1 text-stone-600">মোট {{ $counts->sum() }} জন প্রার্থী — যাচাই শেষ না হলে কেউ যাচাইকৃত নন, কেউ পাবলিক নন। এই পাতা শুধু অ্যাডমিন দেখেন।</p>

<div class="mt-5 flex flex-wrap gap-2 text-sm">
    <a href="{{ route('admin.prospects.index') }}" class="rounded-full border px-3 py-1 {{ $status ? 'border-line bg-white' : 'bg-emerald-900 text-white' }}">সবাই ({{ $counts->sum() }})</a>
    @foreach(\App\Models\Prospect::STATUSES as $key => $label)
        <a href="{{ route('admin.prospects.index', ['status' => $key]) }}" class="rounded-full border px-3 py-1 {{ $status === $key ? 'bg-emerald-900 text-white' : 'border-line bg-white' }}">{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
    @endforeach
</div>
<p class="mt-3 text-sm text-stone-600">যোগাযোগের রাস্তা: আছে {{ $routeCounts['found'] ?? 0 }} · আংশিক {{ $routeCounts['partial'] ?? 0 }} · পাওয়া যায়নি {{ $routeCounts['not_found'] ?? 0 }}@if(($routeCounts['not_found'] ?? 0) > 0) (এই {{ $routeCounts['not_found'] }} জনের জন্য মইনের সাহায্য লাগবে)@endif।</p>

<div class="mt-5 overflow-x-auto rounded-lg border border-line bg-white">
    <table class="w-full text-left text-sm">
        <thead><tr class="border-b border-line"><th class="px-4 py-3">নাম</th><th class="px-4 py-3">ভিত্তি</th><th class="px-4 py-3">অবস্থা</th><th class="px-4 py-3">চেকলিস্ট</th><th class="px-4 py-3">রাস্তা</th><th class="px-4 py-3"></th></tr></thead>
        <tbody>
            @forelse($prospects as $prospect)
                <tr class="border-b border-line">
                    <td class="px-4 py-3 font-semibold">{{ $prospect->name }}</td>
                    <td class="px-4 py-3">{{ $prospect->base_location ?? '—' }}</td>
                    <td class="px-4 py-3">{{ $prospect->statusLabel() }}</td>
                    <td class="px-4 py-3">{{ $prospect->checklistDoneCount() }} / ৬</td>
                    <td class="px-4 py-3">{{ $prospect->contactRouteLabel() }}</td>
                    <td class="px-4 py-3"><a href="{{ route('admin.prospects.show', $prospect) }}" class="text-emerald-800 underline">দেখুন</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-6 text-center text-stone-500">এই অবস্থায় কোনো প্রার্থী নেই।</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $prospects->links() }}</div>
@endsection

@extends('layouts.dashboard')

@section('title', 'বক্তা — অ্যাডমিন')
@section('page_title', 'বক্তা')
@section('dashboard_area', 'admin')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">{{ ($reverify ?? false) ? 'পুনঃযাচাই বাকি — প্রকাশিত বক্তা' : 'বক্তা' }}</h1>
<form method="GET" action="{{ route('admin.speakers.index') }}" class="mt-4 flex flex-wrap gap-2">
    @if($reverify ?? false)<input type="hidden" name="reverify" value="due">@endif
    <input type="search" name="q" value="{{ $q ?? '' }}" placeholder="নাম দিয়ে খুঁজুন" class="rounded-md border border-line px-3 py-2">
    <button type="submit" class="btn-outline btn-sm">খুঁজুন</button>
    @if(($q ?? null) || ($reverify ?? false))<a href="{{ route('admin.speakers.index') }}" class="btn-outline btn-sm">সব বক্তা</a>@endif
</form>
<div class="mt-5 overflow-x-auto rounded-lg border border-line bg-white">
    <table class="w-full text-left text-sm">
        <thead><tr class="border-b border-line"><th class="px-4 py-3">নাম</th><th class="px-4 py-3">জেলা</th><th class="px-4 py-3">অবস্থা</th><th class="px-4 py-3">যাচাই</th><th class="px-4 py-3"></th></tr></thead>
        <tbody>
            @forelse($speakers as $speaker)
                <tr class="border-b border-line">
                    <td class="px-4 py-3 font-semibold">{{ $speaker->name }} @if($speaker->is_sample)<span class="badge-soft">নমুনা</span>@endif</td>
                    <td class="px-4 py-3">{{ $speaker->district?->label() ?? '—' }}</td>
                    <td class="px-4 py-3">{{ __('ui.common.'.$speaker->status) }}</td>
                    <td class="px-4 py-3">{{ $speaker->verified ? 'হ্যাঁ' : 'না' }}</td>
                    <td class="px-4 py-3"><a href="{{ route('admin.speakers.show', $speaker) }}" class="text-emerald-800 underline">দেখুন</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-6 text-center text-stone-500">কোনো বক্তা নেই।</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $speakers->links() }}</div>
@endsection

@extends('layouts.dashboard')

@section('title', 'বক্তা — অ্যাডমিন')
@section('page_title', 'বক্তা')
@section('dashboard_area', 'admin')
@section('content')
<x-admin.page-header :title="($reverify ?? false) ? 'পুনঃযাচাই বাকি — প্রকাশিত বক্তা' : 'বক্তা'"
    :subtitle="($reverify ?? false) ? 'প্রকাশিত বক্তাদের মধ্যে যাঁদের বার্ষিক পুনঃযাচাই বাকি।' : 'সব বক্তার তালিকা — নাম দিয়ে খুঁজে বিস্তারিত দেখুন।'" />
<form method="GET" action="{{ route('admin.speakers.index') }}" class="admin-filter-bar mt-5">
    @if($reverify ?? false)<input type="hidden" name="reverify" value="due">@endif
    <label class="admin-label w-full sm:max-w-sm">নাম
        <input type="search" name="q" value="{{ $q ?? '' }}" placeholder="নাম দিয়ে খুঁজুন" class="admin-input">
    </label>
    <button type="submit" class="btn-outline btn-sm">খুঁজুন</button>
    @if(($q ?? null) || ($reverify ?? false))<a href="{{ route('admin.speakers.index') }}" class="btn-outline btn-sm">সব বক্তা</a>@endif
</form>
<div class="admin-table-wrap mt-5">
    <table class="admin-table">
        <thead><tr><th>নাম</th><th>জেলা</th><th>অবস্থা</th><th>যাচাই</th><th></th></tr></thead>
        <tbody>
            @forelse($speakers as $speaker)
                <tr>
                    <td class="font-semibold">{{ $speaker->name }} @if($speaker->is_sample)<span class="badge-soft">নমুনা</span>@endif</td>
                    <td>{{ $speaker->district?->label() ?? '—' }}</td>
                    <td><span class="admin-status-badge admin-status-{{ match($speaker->status) { 'published' => 'green', 'pending' => 'amber', 'rejected' => 'red', default => 'neutral' } }}">{{ __('ui.common.'.$speaker->status) }}</span></td>
                    <td>{{ $speaker->verified ? 'হ্যাঁ' : 'না' }}</td>
                    <td><a href="{{ route('admin.speakers.show', $speaker) }}" class="admin-row-action">দেখুন</a></td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="admin-empty-state">কোনো বক্তা নেই।</div></td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $speakers->links() }}</div>
@endsection

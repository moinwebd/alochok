@extends('layouts.dashboard')

@section('title', 'বক্তা — অ্যাডমিন')
@section('page_title', 'বক্তা')
@section('dashboard_area', 'admin')
@section('content')
<x-admin.page-header :title="($deleted ?? false) ? 'মুছে ফেলা বক্তা' : (($reverify ?? false) ? 'পুনঃযাচাই বাকি — প্রকাশিত বক্তা' : 'বক্তা')"
    :subtitle="($deleted ?? false) ? 'মুছে ফেলা প্রোফাইল কোথাও দেখা যায় না; ইতিহাস সংরক্ষিত আছে এবং এখান থেকে ফেরত আনা যায়।' : (($reverify ?? false) ? 'প্রকাশিত বক্তাদের মধ্যে যাঁদের বার্ষিক পুনঃযাচাই বাকি।' : 'সব বক্তার তালিকা — নাম দিয়ে খুঁজে বিস্তারিত দেখুন।')" />
<nav class="mt-5 flex flex-wrap gap-2" aria-label="বক্তা তালিকার ধরন">
    <a href="{{ route('admin.speakers.index') }}" class="admin-chip {{ ! ($deleted ?? false) ? 'admin-chip-active' : '' }}">সব বক্তা</a>
    <a href="{{ route('admin.speakers.index', ['deleted' => 1]) }}" class="admin-chip {{ ($deleted ?? false) ? 'admin-chip-active' : '' }}">মুছে ফেলা ({{ $deletedCount ?? 0 }})</a>
    <a href="{{ route('admin.speakers.index', ['re_review' => 1]) }}" class="admin-chip {{ ($reReview ?? false) ? 'admin-chip-active' : '' }}">আবার দেখুন ({{ $reReviewCount ?? 0 }})</a>
</nav>
<form method="GET" action="{{ route('admin.speakers.index') }}" class="admin-filter-bar mt-4">
    @if($reverify ?? false)<input type="hidden" name="reverify" value="due">@endif
    @if($deleted ?? false)<input type="hidden" name="deleted" value="1">@endif
    <label class="admin-label w-full sm:max-w-sm">নাম
        <input type="search" name="q" value="{{ $q ?? '' }}" placeholder="নাম দিয়ে খুঁজুন" class="admin-input">
    </label>
    <button type="submit" class="btn-outline btn-sm">খুঁজুন</button>
    @if(($q ?? null) || ($reverify ?? false))<a href="{{ route('admin.speakers.index', ($deleted ?? false) ? ['deleted' => 1] : []) }}" class="btn-outline btn-sm">সব বক্তা</a>@endif
</form>
<div class="admin-table-wrap mt-5">
    <table class="admin-table">
        <thead><tr><th>নাম</th><th>জেলা</th><th>অবস্থা</th><th>যাচাই</th><th></th></tr></thead>
        <tbody>
            @forelse($speakers as $speaker)
                <tr>
                    <td class="font-semibold">{{ $speaker->name }} @if($speaker->is_sample)<span class="badge-soft">নমুনা</span>@endif @if($speaker->trashed())<span class="admin-status-badge admin-status-red">মুছে ফেলা</span>@endif @if($speaker->needs_re_review)<span class="admin-status-badge admin-status-amber">আবার দেখুন</span>@endif</td>
                    <td>{{ $speaker->district?->label() ?? '—' }}</td>
                    <td><span class="admin-status-badge admin-status-{{ match($speaker->status) { 'published' => 'green', 'pending' => 'amber', 'rejected' => 'red', default => 'neutral' } }}">{{ __('ui.common.'.$speaker->status) }}</span></td>
                    <td>{{ $speaker->verified ? 'হ্যাঁ' : 'না' }}</td>
                    <td>
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('admin.speakers.show', $speaker) }}" class="admin-row-action">দেখুন</a>
                            @if($speaker->trashed())
                                <form method="POST" action="{{ route('admin.speakers.restore', $speaker) }}" data-confirm="“{{ $speaker->name }}” প্রোফাইলটি আগের অবস্থায় ফেরত আনা হবে। নিশ্চিত?">
                                    @csrf<button type="submit" class="btn-primary btn-sm">ফেরত আনুন</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.speakers.destroy', $speaker) }}" data-confirm="“{{ $speaker->name }}” প্রোফাইলটি মুছে ফেলা হবে। প্রোফাইলটি তালিকা, হোমপেজ ও পাবলিক লিংক থেকে অদৃশ্য হয়ে যাবে এবং নতুন বুকিং/প্রশ্ন নেওয়া যাবে না। বুকিং ও রিভিউয়ের ইতিহাস সংরক্ষিত থাকবে এবং পরে ফেরত আনা যাবে। নিশ্চিত?">
                                    @csrf<button type="submit" class="btn-outline-danger btn-sm">মুছে ফেলুন</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="admin-empty-state">{{ ($deleted ?? false) ? 'মুছে ফেলা কোনো বক্তা নেই।' : 'কোনো বক্তা নেই।' }}</div></td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $speakers->links() }}</div>
@endsection

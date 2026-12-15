@extends('layouts.dashboard')

@section('title', 'যাচাই — '.$application->speaker->name)
@section('page_title', 'যাচাই কেন্দ্র')
@section('dashboard_area', 'admin')
@section('content')
<x-admin.page-header :title="'যাচাই — '.$application->speaker->name"
    :back-url="route('admin.verification.index')" back-label="যাচাইকেন্দ্রে ফিরুন">
    <p class="admin-meta mt-2 flex flex-wrap items-center gap-x-2 gap-y-1">অবস্থা: <x-admin.status-badge :status="$application->status" /> · আবেদন: {{ $application->created_at->format('d M Y') }}@if($application->is_reverification) · <span class="badge-pending">পুনঃযাচাই — প্রোফাইল প্রকাশিতই আছে</span>@endif</p>
</x-admin.page-header>
@if($application->duplicate_warning)
    <p class="mt-3 rounded-md border border-amber-200 bg-amber-100 px-4 py-3 text-sm text-amber-900">সতর্কতা: এই নামে আরেকজন বক্তা বা আবেদন ইতিমধ্যে আছে। অনুমোদনের আগে মিলিয়ে দেখুন কোনটি আসল।</p>
@endif

<div class="mt-5 grid gap-6 lg:grid-cols-2">
    <div class="admin-section">
        <h2 class="admin-panel-title">প্রোফাইলের তথ্য</h2>
        <dl class="mt-3 space-y-2 text-sm">
            <div class="flex justify-between gap-4"><dt class="admin-meta shrink-0">পদবি</dt><dd class="min-w-0 break-words text-right">{{ $application->speaker->designation ?? '—' }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="admin-meta shrink-0">প্রতিষ্ঠান</dt><dd class="min-w-0 break-words text-right">{{ $application->speaker->institution ?? '—' }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="admin-meta shrink-0">আবেদনকারীর নাম</dt><dd class="min-w-0 break-words text-right">{{ $application->user?->name ?? '—' }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="admin-meta shrink-0">ইমেইল</dt><dd class="min-w-0 break-words text-right">{{ $application->user?->email ?? '—' }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="admin-meta shrink-0">ফোন (ভিডিও কলের জন্য)</dt><dd class="min-w-0 break-words text-right">{{ $application->user?->phone ?? '—' }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="admin-meta shrink-0">ক্যাটাগরি</dt><dd class="min-w-0 break-words text-right">{{ $application->speaker->categoryLabel() }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="admin-meta shrink-0">জেলা / বিভাগ</dt><dd class="min-w-0 break-words text-right">{{ $application->speaker->district?->label() ?? '—' }}@if($application->speaker->division) · {{ $application->speaker->division->label() }}@endif</dd></div>
            <div class="flex justify-between gap-4"><dt class="admin-meta shrink-0">বিষয়</dt><dd class="min-w-0 break-words text-right">{{ implode(', ', $application->speaker->topicLabels()) }}</dd></div>
            @foreach($application->speaker->education ?? [] as $edu)
                <div class="flex justify-between gap-4"><dt class="admin-meta shrink-0">শিক্ষা</dt><dd class="min-w-0 break-words text-right">{{ $edu['degree'] ?? '' }}@if(!empty($edu['institution'])) — {{ $edu['institution'] }}@endif</dd></div>
            @endforeach
            @if($application->speaker->bio)<div><dt class="admin-meta">পরিচিতি</dt><dd class="mt-1 break-words whitespace-pre-line">{{ $application->speaker->bio }}</dd></div>@endif
            <div class="flex justify-between gap-4"><dt class="admin-meta shrink-0">ফেসবুক</dt><dd class="min-w-0 break-words text-right">@if($application->speaker->facebook_url)<a href="{{ $application->speaker->facebook_url }}" target="_blank" rel="noopener" class="admin-panel-link">লিংক</a>@else — @endif</dd></div>
            <div class="flex justify-between gap-4"><dt class="admin-meta shrink-0">ইউটিউব</dt><dd class="min-w-0 break-words text-right">@if($application->speaker->youtube_url)<a href="{{ $application->speaker->youtube_url }}" target="_blank" rel="noopener" class="admin-panel-link">লিংক</a>@else — @endif</dd></div>
            <div class="flex justify-between gap-4"><dt class="admin-meta shrink-0">ডেমো ভিডিও</dt><dd class="min-w-0 break-words text-right">@if($application->speaker->demo_video_url)<a href="{{ $application->speaker->demo_video_url }}" target="_blank" rel="noopener" class="admin-panel-link">লিংক</a>@else — @endif</dd></div>
        </dl>
        @if($application->references)
            <h3 class="admin-panel-title mt-5">রেফারেন্স</h3>
            <ul class="mt-1 list-disc pl-5 text-sm">
                @foreach($application->references as $ref)
                    <li>{{ $ref['name'] ?? '' }} @if(!empty($ref['phone'])) — {{ $ref['phone'] }} @endif</li>
                @endforeach
            </ul>
        @endif
        <div class="mt-5 rounded-[14px] border border-line bg-paper p-4 text-sm">
            <p class="font-semibold">জমা দেওয়া নথি (শুধু অ্যাডমিন)</p>
            <div class="mt-2 flex flex-wrap gap-2">
                @if($application->nid_document_path)
                    <a href="{{ route('admin.verification.document', [$application, 'nid']) }}" class="btn-outline btn-sm">এনআইডি দেখুন/নামান</a>
                @else
                    <span class="text-amber-800">এনআইডি জমা হয়নি — এনআইডি ছাড়া অনুমোদন করা যাবে না। বাতিল করে কারণে লিখুন যেন বক্তা এনআইডিসহ আবার আবেদন করেন।</span>
                @endif
                @if($application->certificate_document_path)
                    <a href="{{ route('admin.verification.document', [$application, 'certificate']) }}" class="btn-outline btn-sm">সার্টিফিকেট দেখুন/নামান</a>
                @else
                    <span class="text-stone-500">সার্টিফিকেট জমা হয়নি।</span>
                @endif
            </div>
            <p class="admin-help">নথি private ডিস্কে থাকে — এই লিংক শুধু অ্যাডমিন লগইনে কাজ করে।</p>
        </div>
    </div>

    @if($application->status === 'pending')
    <form method="POST" action="{{ route('admin.verification.steps', $application) }}" class="admin-section">
        @csrf
        <h2 class="admin-panel-title">৪ ধাপ</h2>
        <div class="mt-3 space-y-2 text-sm">
            <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border border-line px-3 py-2"><input type="checkbox" name="step_identity" value="1" @checked($application->step_identity)> ধাপ ১ — পরিচয় ও নথি দেখা হয়েছে</label>
            <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border border-line px-3 py-2"><input type="checkbox" name="step_video_call" value="1" @checked($application->step_video_call)> ধাপ ২ — ভিডিও কলে পরিচয় মিলেছে</label>
            <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border border-line px-3 py-2"><input type="checkbox" name="step_institution" value="1" @checked($application->step_institution)> ধাপ ৩ — প্রতিষ্ঠান/রেফারেন্স থেকে নিশ্চিত</label>
            <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border border-line px-3 py-2"><input type="checkbox" name="step_social" value="1" @checked($application->step_social)> ধাপ ৪ — অফিসিয়াল পেজ মিলেছে</label>
        </div>
        <div class="mt-3">
            <label for="video_call_notes" class="admin-label">ভিডিও কলের নোট</label>
            <textarea id="video_call_notes" name="video_call_notes" rows="2" class="admin-input">{{ old('video_call_notes', $application->video_call_notes) }}</textarea>
        </div>
        <div class="mt-3">
            <label for="institution_notes" class="admin-label">প্রতিষ্ঠান যাচাইয়ের নোট</label>
            <textarea id="institution_notes" name="institution_notes" rows="2" class="admin-input">{{ old('institution_notes', $application->institution_notes) }}</textarea>
        </div>
        <button type="submit" class="btn-primary mt-4">ধাপ সংরক্ষণ করুন</button>
    </form>
    @endif
</div>

@if($application->status === 'pending')
<div class="admin-section mt-5">
    <h2 class="admin-panel-title">সিদ্ধান্ত</h2>
    <div class="mt-4 flex flex-wrap items-end gap-x-6 gap-y-4">
    <form method="POST" action="{{ route('admin.verification.approve', $application) }}" data-confirm="৪ ধাপ সম্পন্ন হয়েছে তো? অনুমোদন করলে প্রোফাইল প্রকাশিত হবে।">
        @csrf<button type="submit" class="btn-primary">অনুমোদন করুন ও প্রকাশ করুন</button>
    </form>
    <form method="POST" action="{{ route('admin.verification.reject', $application) }}" class="flex flex-wrap items-end gap-2">
        @csrf
        <label class="admin-label min-w-0 flex-1 basis-56">বাতিলের কারণ
            <input type="text" name="reason" required placeholder="বাতিলের কারণ লিখুন *" class="admin-input">
        </label>
        <button type="submit" class="btn-outline-danger">বাতিল করুন</button>
    </form>
    </div>
</div>
@else
    <section class="admin-section mt-5">
        <h2 class="admin-panel-title">সিদ্ধান্তের রেকর্ড</h2>
        <dl class="mt-3 space-y-2 text-sm">
            <div class="flex justify-between gap-4"><dt class="admin-meta shrink-0">সিদ্ধান্ত</dt><dd class="min-w-0 break-words text-right"><x-admin.status-badge :status="$application->status" />{{ $application->is_reverification ? ' (পুনঃযাচাই)' : '' }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="admin-meta shrink-0">সিদ্ধান্ত দিয়েছেন</dt><dd class="min-w-0 break-words text-right">{{ $application->reviewedBy?->name ?? '—' }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="admin-meta shrink-0">সিদ্ধান্তের তারিখ</dt><dd class="min-w-0 break-words text-right">{{ $application->reviewed_at?->format('d M Y H:i') ?? '—' }}</dd></div>
            @if($application->rejection_reason)
                <div><dt class="admin-meta">বাতিলের কারণ</dt><dd class="mt-1 break-words">{{ $application->rejection_reason }}</dd></div>
            @endif
        </dl>
        <h3 class="admin-panel-title mt-5">৪ ধাপের অবস্থা</h3>
        <ul class="mt-2 space-y-1 text-sm">
            <li>{{ $application->step_identity ? '✓' : '—' }} ধাপ ১ — পরিচয় ও নথি</li>
            <li>{{ $application->step_video_call ? '✓' : '—' }} ধাপ ২ — ভিডিও কল</li>
            <li>{{ $application->step_institution ? '✓' : '—' }} ধাপ ৩ — প্রতিষ্ঠান/রেফারেন্স</li>
            <li>{{ $application->step_social ? '✓' : '—' }} ধাপ ৪ — অফিসিয়াল পেজ</li>
        </ul>
        @if($application->video_call_notes)
            <p class="mt-3 text-sm"><span class="font-semibold">ভিডিও কলের নোট:</span> {{ $application->video_call_notes }}</p>
        @endif
        @if($application->institution_notes)
            <p class="mt-1 text-sm"><span class="font-semibold">প্রতিষ্ঠান যাচাইয়ের নোট:</span> {{ $application->institution_notes }}</p>
        @endif
    </section>
@endif
@endsection

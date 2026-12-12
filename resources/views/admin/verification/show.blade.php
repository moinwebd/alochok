@extends('layouts.dashboard')

@section('title', 'যাচাই — '.$application->speaker->name)
@section('page_title', 'যাচাই কেন্দ্র')
@section('dashboard_area', 'admin')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">যাচাই — {{ $application->speaker->name }}</h1>
<p class="mt-1 text-stone-600">অবস্থা: {{ __('ui.status.'.$application->status) }} · আবেদন: {{ $application->created_at->format('d M Y') }}@if($application->is_reverification) · <span class="badge-pending">পুনঃযাচাই — প্রোফাইল প্রকাশিতই আছে</span>@endif</p>
@if($application->duplicate_warning)
    <p class="mt-3 rounded-md border border-amber-200 bg-amber-100 px-4 py-3 text-sm text-amber-900">সতর্কতা: এই নামে আরেকজন বক্তা বা আবেদন ইতিমধ্যে আছে। অনুমোদনের আগে মিলিয়ে দেখুন কোনটি আসল।</p>
@endif

<div class="mt-5 grid gap-6 lg:grid-cols-2">
    <div class="rounded-lg border border-line bg-white p-5">
        <h2 class="font-semibold text-emerald-900">প্রোফাইলের তথ্য</h2>
        <dl class="mt-2 space-y-1 text-sm">
            <div class="flex justify-between"><dt class="text-stone-500">পদবি</dt><dd>{{ $application->speaker->designation ?? '—' }}</dd></div>
            <div class="flex justify-between"><dt class="text-stone-500">প্রতিষ্ঠান</dt><dd>{{ $application->speaker->institution ?? '—' }}</dd></div>
            <div class="flex justify-between"><dt class="text-stone-500">আবেদনকারীর নাম</dt><dd>{{ $application->user?->name ?? '—' }}</dd></div>
            <div class="flex justify-between"><dt class="text-stone-500">ইমেইল</dt><dd>{{ $application->user?->email ?? '—' }}</dd></div>
            <div class="flex justify-between"><dt class="text-stone-500">ফোন (ভিডিও কলের জন্য)</dt><dd>{{ $application->user?->phone ?? '—' }}</dd></div>
            <div class="flex justify-between"><dt class="text-stone-500">ক্যাটাগরি</dt><dd>{{ $application->speaker->categoryLabel() }}</dd></div>
            <div class="flex justify-between"><dt class="text-stone-500">জেলা / বিভাগ</dt><dd>{{ $application->speaker->district?->label() ?? '—' }}@if($application->speaker->division) · {{ $application->speaker->division->label() }}@endif</dd></div>
            <div class="flex justify-between"><dt class="text-stone-500">বিষয়</dt><dd>{{ implode(', ', $application->speaker->topicLabels()) }}</dd></div>
            @foreach($application->speaker->education ?? [] as $edu)
                <div class="flex justify-between"><dt class="text-stone-500">শিক্ষা</dt><dd>{{ $edu['degree'] ?? '' }}@if(!empty($edu['institution'])) — {{ $edu['institution'] }}@endif</dd></div>
            @endforeach
            @if($application->speaker->bio)<div><dt class="text-stone-500">পরিচিতি</dt><dd class="mt-1 whitespace-pre-line">{{ $application->speaker->bio }}</dd></div>@endif
            <div class="flex justify-between"><dt class="text-stone-500">ফেসবুক</dt><dd>@if($application->speaker->facebook_url)<a href="{{ $application->speaker->facebook_url }}" target="_blank" rel="noopener" class="text-emerald-800 underline">লিংক</a>@else — @endif</dd></div>
            <div class="flex justify-between"><dt class="text-stone-500">ইউটিউব</dt><dd>@if($application->speaker->youtube_url)<a href="{{ $application->speaker->youtube_url }}" target="_blank" rel="noopener" class="text-emerald-800 underline">লিংক</a>@else — @endif</dd></div>
            <div class="flex justify-between"><dt class="text-stone-500">ডেমো ভিডিও</dt><dd>@if($application->speaker->demo_video_url)<a href="{{ $application->speaker->demo_video_url }}" target="_blank" rel="noopener" class="text-emerald-800 underline">লিংক</a>@else — @endif</dd></div>
        </dl>
        @if($application->references)
            <h3 class="mt-4 font-semibold">রেফারেন্স</h3>
            <ul class="mt-1 list-disc pl-5 text-sm">
                @foreach($application->references as $ref)
                    <li>{{ $ref['name'] ?? '' }} @if(!empty($ref['phone'])) — {{ $ref['phone'] }} @endif</li>
                @endforeach
            </ul>
        @endif
        <div class="mt-4 rounded-md border border-line bg-paper p-3 text-sm">
            <p class="font-semibold">জমা দেওয়া নথি (শুধু অ্যাডমিন)</p>
            <div class="mt-2 flex flex-wrap gap-2">
                @if($application->nid_document_path)
                    <a href="{{ route('admin.verification.document', [$application, 'nid']) }}" class="btn-outline btn-sm">এনআইডি দেখুন/নামান</a>
                @else
                    <span class="text-amber-800">এনআইডি জমা হয়নি।</span>
                @endif
                @if($application->certificate_document_path)
                    <a href="{{ route('admin.verification.document', [$application, 'certificate']) }}" class="btn-outline btn-sm">সার্টিফিকেট দেখুন/নামান</a>
                @else
                    <span class="text-stone-500">সার্টিফিকেট জমা হয়নি।</span>
                @endif
            </div>
            <p class="mt-1 text-xs text-stone-500">নথি private ডিস্কে থাকে — এই লিংক শুধু অ্যাডমিন লগইনে কাজ করে।</p>
        </div>
    </div>

    @if($application->status === 'pending')
    <form method="POST" action="{{ route('admin.verification.steps', $application) }}" class="rounded-lg border border-line bg-white p-5">
        @csrf
        <h2 class="font-semibold text-emerald-900">৪ ধাপ</h2>
        <div class="mt-3 space-y-2 text-sm">
            <label class="flex items-center gap-2"><input type="checkbox" name="step_identity" value="1" @checked($application->step_identity)> ধাপ ১ — পরিচয় ও নথি দেখা হয়েছে</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="step_video_call" value="1" @checked($application->step_video_call)> ধাপ ২ — ভিডিও কলে পরিচয় মিলেছে</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="step_institution" value="1" @checked($application->step_institution)> ধাপ ৩ — প্রতিষ্ঠান/রেফারেন্স থেকে নিশ্চিত</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="step_social" value="1" @checked($application->step_social)> ধাপ ৪ — অফিসিয়াল পেজ মিলেছে</label>
        </div>
        <div class="mt-3">
            <label for="video_call_notes" class="text-sm font-semibold">ভিডিও কলের নোট</label>
            <textarea id="video_call_notes" name="video_call_notes" rows="2" class="mt-1 w-full rounded-md border border-line px-3 py-2">{{ old('video_call_notes', $application->video_call_notes) }}</textarea>
        </div>
        <div class="mt-3">
            <label for="institution_notes" class="text-sm font-semibold">প্রতিষ্ঠান যাচাইয়ের নোট</label>
            <textarea id="institution_notes" name="institution_notes" rows="2" class="mt-1 w-full rounded-md border border-line px-3 py-2">{{ old('institution_notes', $application->institution_notes) }}</textarea>
        </div>
        <button type="submit" class="btn-primary mt-4">ধাপ সংরক্ষণ করুন</button>
    </form>
    @endif
</div>

@if($application->status === 'pending')
<div class="mt-5 flex flex-wrap gap-3">
    <form method="POST" action="{{ route('admin.verification.approve', $application) }}" data-confirm="৪ ধাপ সম্পন্ন হয়েছে তো? অনুমোদন করলে প্রোফাইল প্রকাশিত হবে।">
        @csrf<button type="submit" class="btn-primary">অনুমোদন করুন ও প্রকাশ করুন</button>
    </form>
    <form method="POST" action="{{ route('admin.verification.reject', $application) }}" class="flex gap-2">
        @csrf
        <input type="text" name="reason" required placeholder="বাতিলের কারণ লিখুন *" class="rounded-md border border-line px-3 py-2">
        <button type="submit" class="btn-danger">বাতিল করুন</button>
    </form>
</div>
@else
    <section class="mt-5 rounded-lg border border-line bg-white p-5">
        <h2 class="font-semibold text-emerald-900">সিদ্ধান্তের রেকর্ড</h2>
        <dl class="mt-3 space-y-2 text-sm">
            <div class="flex justify-between"><dt class="text-stone-500">সিদ্ধান্ত</dt><dd>{{ __('ui.status.'.$application->status) }}{{ $application->is_reverification ? ' (পুনঃযাচাই)' : '' }}</dd></div>
            <div class="flex justify-between"><dt class="text-stone-500">সিদ্ধান্ত দিয়েছেন</dt><dd>{{ $application->reviewedBy?->name ?? '—' }}</dd></div>
            <div class="flex justify-between"><dt class="text-stone-500">সিদ্ধান্তের তারিখ</dt><dd>{{ $application->reviewed_at?->format('d M Y H:i') ?? '—' }}</dd></div>
            @if($application->rejection_reason)
                <div><dt class="text-stone-500">বাতিলের কারণ</dt><dd class="mt-1">{{ $application->rejection_reason }}</dd></div>
            @endif
        </dl>
        <h3 class="mt-4 font-semibold">৪ ধাপের অবস্থা</h3>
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

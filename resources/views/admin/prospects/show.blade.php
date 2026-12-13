@extends('layouts.dashboard')

@section('title', $prospect->name.' — প্রার্থী — অ্যাডমিন')
@section('page_title', 'প্রার্থী তালিকা')
@section('dashboard_area', 'admin')
@section('content')
<x-admin.page-header :title="$prospect->name"
    :subtitle="collect([$prospect->base_location, $prospect->district?->label()])->filter()->implode(' · ')"
    :back-url="route('admin.prospects.index')" back-label="প্রার্থী তালিকায় ফিরুন">
    <p class="admin-meta mt-2 flex flex-wrap items-center gap-x-2 gap-y-1">অবস্থা: <span class="admin-status-badge admin-status-{{ match($prospect->status) { 'verified' => 'green', 'contacted', 'verification_in_progress' => 'amber', 'rejected' => 'red', default => 'neutral' } }}">{{ $prospect->statusLabel() }}</span> · যোগাযোগের রাস্তা: {{ $prospect->contactRouteLabel() }} · চেকলিস্ট: {{ $prospect->checklistDoneCount() }} / ৬ সম্পন্ন</p>
</x-admin.page-header>
@if($prospect->speaker?->verified && $prospect->speaker?->status === 'published')
    <p class="mt-3 text-sm font-semibold text-emerald-800">সংযুক্ত বক্তা যাচাইকৃত ও প্রকাশিত।</p>
@else
    <p class="mt-3 text-sm font-semibold text-amber-800">এটি প্রার্থী — এখনো যাচাইকৃত বক্তা নন, প্রকাশিতও নন।</p>
@endif
@if($prospect->speaker)
    <p class="mt-2 text-sm">সংযুক্ত বক্তা: <a href="{{ route('admin.speakers.show', $prospect->speaker) }}" class="admin-panel-link">{{ $prospect->speaker->name }}</a>
        ({{ $prospect->speaker->verified ? ($prospect->speaker->status === 'published' ? 'যাচাইকৃত ও প্রকাশিত' : 'যাচাইকৃত, অপ্রকাশিত') : 'খসড়া, যাচাই হয়নি' }})</p>
@endif

<div class="mt-5 grid gap-6 lg:grid-cols-2">
    <div class="admin-section">
        <h2 class="admin-panel-title">তথ্য (তালিকা ও অনবোর্ডিং প্যাক থেকে)</h2>
        <dl class="mt-3 space-y-2 text-sm">
            <div><dt class="admin-label">বিষয়</dt><dd class="mt-0.5 break-words">{{ implode(', ', $prospect->topics ?? []) ?: '—' }}</dd></div>
            @if($prospect->facebook_url)<div><dt class="admin-label">ফেসবুক</dt><dd class="mt-0.5 break-words"><a href="{{ $prospect->facebook_url }}" target="_blank" rel="noopener" class="admin-panel-link break-all">{{ $prospect->facebook_url }}</a></dd></div>@endif
            @if($prospect->youtube_url)<div><dt class="admin-label">ইউটিউব</dt><dd class="mt-0.5 break-words"><a href="{{ $prospect->youtube_url }}" target="_blank" rel="noopener" class="admin-panel-link break-all">{{ $prospect->youtube_url }}</a></dd></div>@endif
            @if($prospect->website_url)<div><dt class="admin-label">ওয়েবসাইট</dt><dd class="mt-0.5 break-words"><a href="{{ $prospect->website_url }}" target="_blank" rel="noopener" class="admin-panel-link break-all">{{ $prospect->website_url }}</a></dd></div>@endif
            @if($prospect->email)<div><dt class="admin-label">ইমেইল</dt><dd class="mt-0.5 break-words">{{ $prospect->email }} <span class="admin-meta">(প্রকাশিত ঠিকানা — বক্তার কাছে নিশ্চিত করতে হবে)</span></dd></div>@endif
            <div><dt class="admin-label">যোগাযোগের রাস্তা</dt><dd class="mt-0.5 break-words">{{ $prospect->contact_route ?? '—' }}</dd></div>
            @if($prospect->contact_route_note)<div><dt class="admin-label">সতর্কতা</dt><dd class="text-amber-800">{{ $prospect->contact_route_note }}</dd></div>@endif
            @if($prospect->notes)<div><dt class="admin-label">নোট</dt><dd class="mt-0.5 break-words">{{ $prospect->notes }}</dd></div>@endif
            @if($prospect->rejection_reason)<div><dt class="admin-label">বাতিলের কারণ</dt><dd class="mt-0.5 break-words">{{ $prospect->rejection_reason }}</dd></div>@endif
        </dl>
    </div>

    <div class="admin-section">
        <h2 class="admin-panel-title">অবস্থা বদলান</h2>
        <form method="POST" action="{{ route('admin.prospects.status', $prospect) }}" class="mt-4 space-y-3">
            @csrf
            <label class="admin-label">অবস্থা
                <select name="status" class="admin-input">
                    @foreach(\App\Models\Prospect::SETTABLE_STATUSES as $key)
                    <option value="{{ $key }}" @selected($prospect->status === $key)>{{ \App\Models\Prospect::STATUSES[$key] }}</option>
                    @endforeach
                    <option value="verified" @selected($prospect->status === 'verified')>যাচাই সম্পন্ন (শুধু সংযুক্ত বক্তা যাচাই হলে)</option>
                </select>
            </label>
            <label class="admin-label">বাতিলের কারণ
                <input type="text" name="rejection_reason" placeholder="বাতিলের কারণ (বাতিল করলে আবশ্যক)" class="admin-input">
            </label>
            <button type="submit" class="btn-primary btn-sm">সংরক্ষণ</button>
        </form>

        <h2 class="admin-panel-title mt-6">যাচাই চেকলিস্ট (৬ ধাপ)</h2>
        <ul class="mt-3 space-y-2 text-sm">
            @foreach(\App\Models\Prospect::CHECKLIST_STEPS as $key => $label)
                <li class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-2">
                    <span class="flex flex-wrap items-center gap-2">{{ $label }} <span class="admin-status-badge {{ $prospect->checklist()[$key] === 'done' ? 'admin-status-green' : 'admin-status-neutral' }}">{{ $prospect->checklist()[$key] === 'done' ? 'সম্পন্ন' : 'বাকি' }}</span></span>
                    <form method="POST" action="{{ route('admin.prospects.checklist', $prospect) }}">
                        @csrf
                        <input type="hidden" name="step" value="{{ $key }}">
                        <input type="hidden" name="value" value="{{ $prospect->checklist()[$key] === 'done' ? 'pending' : 'done' }}">
                        <button type="submit" class="btn-outline btn-sm">{{ $prospect->checklist()[$key] === 'done' ? 'বাকি করুন' : 'সম্পন্ন করুন' }}</button>
                    </form>
                </li>
            @endforeach
        </ul>

        @if(! $prospect->speaker)
            <h2 class="admin-panel-title mt-6">খসড়া বক্তা তৈরি করুন</h2>
            <p class="admin-section-note">শুধু "যাচাই চলছে" অবস্থায়। তৈরি হওয়া প্রোফাইল খসড়া ও অযাচাইকৃত থাকবে — প্রকাশের আগে ৪ ধাপের যাচাই শেষ করতে হবে।</p>
            <form method="POST" action="{{ route('admin.prospects.convert', $prospect) }}" class="mt-3 space-y-3">
                @csrf
                <label class="admin-label">বক্তা অ্যাকাউন্টের ইমেইল (থাকলে)
                    <input type="email" name="owner_email" placeholder="বক্তা অ্যাকাউন্টের ইমেইল (থাকলে)" class="admin-input">
                </label>
                <p class="admin-help">মালিকের ইমেইল দিলে যাচাই আবেদনও তৈরি হবে। না দিলে পরে বক্তা পাতা থেকে মালিক যুক্ত করা যাবে।</p>
                <button type="submit" class="btn-primary btn-sm" {{ $prospect->status !== 'verification_in_progress' ? 'disabled' : '' }}>খসড়া বক্তা তৈরি করুন</button>
            </form>
        @endif
    </div>

    <div class="admin-section lg:col-span-2">
        <h2 class="admin-panel-title">তথ্য হালনাগাদ</h2>
        <form method="POST" action="{{ route('admin.prospects.update', $prospect) }}" class="mt-4 grid gap-4 md:grid-cols-2">
            @csrf
            <label class="admin-label">নাম *
                <input type="text" name="name" value="{{ old('name', $prospect->name) }}" required placeholder="নাম *" class="admin-input">
            </label>
            <label class="admin-label">ইংরেজি নাম
                <input type="text" name="name_en" value="{{ old('name_en', $prospect->name_en) }}" placeholder="English name" class="admin-input">
            </label>
            <label class="admin-label">ভিত্তি/এলাকা
                <input type="text" name="base_location" value="{{ old('base_location', $prospect->base_location) }}" placeholder="ভিত্তি/এলাকা" class="admin-input">
            </label>
            <label class="admin-label">জেলা
                <select name="district_id" class="admin-input">
                    <option value="">জেলা বাছুন</option>
                    @foreach($districts ?? [] as $district)
                    <option value="{{ $district->id }}" @selected(old('district_id', $prospect->district_id) == $district->id)>{{ $district->label() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="admin-label md:col-span-2">বিষয় (কমা দিয়ে আলাদা করুন)
                <input type="text" name="topics_text" value="{{ old('topics_text', implode(', ', $prospect->topics ?? [])) }}" placeholder="বিষয় (কমা দিয়ে আলাদা করুন)" class="admin-input">
            </label>
            <label class="admin-label">যোগাযোগের রাস্তা
                <input type="text" name="contact_route" value="{{ old('contact_route', $prospect->contact_route) }}" placeholder="যোগাযোগের রাস্তা" class="admin-input">
            </label>
            <label class="admin-label">রাস্তার অবস্থা
                <select name="contact_route_status" class="admin-input">
                    @foreach(\App\Models\Prospect::CONTACT_ROUTE_STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected($prospect->contact_route_status === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="admin-label">প্রকাশিত ইমেইল
                <input type="email" name="email" value="{{ old('email', $prospect->email) }}" placeholder="প্রকাশিত ইমেইল" class="admin-input">
            </label>
            <label class="admin-label">ফেসবুক লিংক
                <input type="url" name="facebook_url" value="{{ old('facebook_url', $prospect->facebook_url) }}" placeholder="ফেসবুক লিংক" class="admin-input">
            </label>
            <label class="admin-label">ইউটিউব লিংক
                <input type="url" name="youtube_url" value="{{ old('youtube_url', $prospect->youtube_url) }}" placeholder="ইউটিউব লিংক" class="admin-input">
            </label>
            <label class="admin-label">ওয়েবসাইট লিংক
                <input type="url" name="website_url" value="{{ old('website_url', $prospect->website_url) }}" placeholder="ওয়েবসাইট লিংক" class="admin-input">
            </label>
            <label class="admin-label md:col-span-2">সতর্কতা/নোট
                <input type="text" name="contact_route_note" value="{{ old('contact_route_note', $prospect->contact_route_note) }}" placeholder="সতর্কতা/নোট" class="admin-input">
            </label>
            <label class="admin-label md:col-span-2">নোট
                <textarea name="notes" rows="2" placeholder="নোট" class="admin-input">{{ old('notes', $prospect->notes) }}</textarea>
            </label>
            <button type="submit" class="btn-primary btn-sm w-fit">তথ্য সংরক্ষণ করুন</button>
        </form>
    </div>

    <div class="admin-section lg:col-span-2">
        <h2 class="admin-panel-title">যোগাযোগের রেকর্ড</h2>
        <form method="POST" action="{{ route('admin.prospects.contact', $prospect) }}" class="mt-4 grid gap-4 md:grid-cols-4">
            @csrf
            <label class="admin-label">যোগাযোগের তারিখ
                <input type="date" name="contacted_at" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required class="admin-input">
            </label>
            <label class="admin-label">মাধ্যম
                <select name="channel" class="admin-input">
                    @foreach(\App\Models\ProspectContactLog::CHANNELS as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="admin-label">ফলাফল
                <select name="outcome" class="admin-input">
                    @foreach(\App\Models\ProspectContactLog::OUTCOMES as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="admin-label">সংক্ষিপ্ত নোট (ঐচ্ছিক)
                <input type="text" name="note" placeholder="সংক্ষিপ্ত নোট (ঐচ্ছিক)" class="admin-input">
            </label>
            <button type="submit" class="btn-primary btn-sm md:col-span-4 w-fit">রেকর্ড যোগ করুন</button>
        </form>
        <ul class="mt-4 space-y-2 text-sm">
            @forelse($prospect->contactLogs as $log)
                <li class="border-b border-line pb-2">{{ $log->contacted_at->format('d M Y') }} · {{ \App\Models\ProspectContactLog::CHANNELS[$log->channel] ?? $log->channel }} · {{ \App\Models\ProspectContactLog::OUTCOMES[$log->outcome] ?? $log->outcome }}@if($log->note) — {{ $log->note }}@endif @if($log->admin)<span class="admin-meta">({{ $log->admin->name }})</span>@endif</li>
            @empty
                <li class="admin-empty-state">এখনো কোনো যোগাযোগের রেকর্ড নেই।</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection

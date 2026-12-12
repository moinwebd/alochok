@extends('layouts.dashboard')

@section('title', $prospect->name.' — প্রার্থী — অ্যাডমিন')
@section('page_title', 'প্রার্থী তালিকা')
@section('dashboard_area', 'admin')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">{{ $prospect->name }}</h1>
<p class="mt-1 text-stone-600">{{ $prospect->base_location ?? '' }} · {{ $prospect->district?->label() ?? '' }}</p>
<p class="mt-1 text-sm">অবস্থা: <strong>{{ $prospect->statusLabel() }}</strong> · যোগাযোগের রাস্তা: {{ $prospect->contactRouteLabel() }} · চেকলিস্ট: {{ $prospect->checklistDoneCount() }} / ৬ সম্পন্ন</p>
@if($prospect->speaker?->verified && $prospect->speaker?->status === 'published')
    <p class="mt-1 text-sm font-semibold text-emerald-800">সংযুক্ত বক্তা যাচাইকৃত ও প্রকাশিত।</p>
@else
    <p class="mt-1 text-sm font-semibold text-amber-800">এটি প্রার্থী — এখনো যাচাইকৃত বক্তা নন, প্রকাশিতও নন।</p>
@endif
@if($prospect->speaker)
    <p class="mt-1 text-sm">সংযুক্ত বক্তা: <a href="{{ route('admin.speakers.show', $prospect->speaker) }}" class="text-emerald-800 underline">{{ $prospect->speaker->name }}</a>
        ({{ $prospect->speaker->verified ? ($prospect->speaker->status === 'published' ? 'যাচাইকৃত ও প্রকাশিত' : 'যাচাইকৃত, অপ্রকাশিত') : 'খসড়া, যাচাই হয়নি' }})</p>
@endif

<div class="mt-5 grid gap-6 lg:grid-cols-2">
    <div class="rounded-lg border border-line bg-white p-5">
        <h2 class="font-semibold text-emerald-900">তথ্য (তালিকা ও অনবোর্ডিং প্যাক থেকে)</h2>
        <dl class="mt-3 space-y-2 text-sm">
            <div><dt class="font-semibold">বিষয়</dt><dd>{{ implode(', ', $prospect->topics ?? []) ?: '—' }}</dd></div>
            @if($prospect->facebook_url)<div><dt class="font-semibold">ফেসবুক</dt><dd><a href="{{ $prospect->facebook_url }}" target="_blank" rel="noopener" class="text-emerald-800 underline break-all">{{ $prospect->facebook_url }}</a></dd></div>@endif
            @if($prospect->youtube_url)<div><dt class="font-semibold">ইউটিউব</dt><dd><a href="{{ $prospect->youtube_url }}" target="_blank" rel="noopener" class="text-emerald-800 underline break-all">{{ $prospect->youtube_url }}</a></dd></div>@endif
            @if($prospect->website_url)<div><dt class="font-semibold">ওয়েবসাইট</dt><dd><a href="{{ $prospect->website_url }}" target="_blank" rel="noopener" class="text-emerald-800 underline break-all">{{ $prospect->website_url }}</a></dd></div>@endif
            @if($prospect->email)<div><dt class="font-semibold">ইমেইল</dt><dd>{{ $prospect->email }} <span class="text-stone-500">(প্রকাশিত ঠিকানা — বক্তার কাছে নিশ্চিত করতে হবে)</span></dd></div>@endif
            <div><dt class="font-semibold">যোগাযোগের রাস্তা</dt><dd>{{ $prospect->contact_route ?? '—' }}</dd></div>
            @if($prospect->contact_route_note)<div><dt class="font-semibold">সতর্কতা</dt><dd class="text-amber-800">{{ $prospect->contact_route_note }}</dd></div>@endif
            @if($prospect->notes)<div><dt class="font-semibold">নোট</dt><dd>{{ $prospect->notes }}</dd></div>@endif
            @if($prospect->rejection_reason)<div><dt class="font-semibold">বাতিলের কারণ</dt><dd>{{ $prospect->rejection_reason }}</dd></div>@endif
        </dl>
    </div>

    <div class="rounded-lg border border-line bg-white p-5">
        <h2 class="font-semibold text-emerald-900">অবস্থা বদলান</h2>
        <form method="POST" action="{{ route('admin.prospects.status', $prospect) }}" class="mt-3 space-y-2">
            @csrf
            <select name="status" class="w-full rounded-md border border-line px-3 py-2">
                @foreach(\App\Models\Prospect::SETTABLE_STATUSES as $key)
                    <option value="{{ $key }}" @selected($prospect->status === $key)>{{ \App\Models\Prospect::STATUSES[$key] }}</option>
                @endforeach
                <option value="verified" @selected($prospect->status === 'verified')>যাচাই সম্পন্ন (শুধু সংযুক্ত বক্তা যাচাই হলে)</option>
            </select>
            <input type="text" name="rejection_reason" placeholder="বাতিলের কারণ (বাতিল করলে আবশ্যক)" class="w-full rounded-md border border-line px-3 py-2">
            <button type="submit" class="btn-primary btn-sm">সংরক্ষণ</button>
        </form>

        <h2 class="mt-6 font-semibold text-emerald-900">যাচাই চেকলিস্ট (৬ ধাপ)</h2>
        <ul class="mt-3 space-y-2 text-sm">
            @foreach(\App\Models\Prospect::CHECKLIST_STEPS as $key => $label)
                <li class="flex items-center justify-between gap-2 border-b border-line pb-2">
                    <span>{{ $label }} — <strong>{{ $prospect->checklist()[$key] === 'done' ? 'সম্পন্ন' : 'বাকি' }}</strong></span>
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
            <h2 class="mt-6 font-semibold text-emerald-900">খসড়া বক্তা তৈরি করুন</h2>
            <p class="text-sm text-stone-500">শুধু "যাচাই চলছে" অবস্থায়। তৈরি হওয়া প্রোফাইল খসড়া ও অযাচাইকৃত থাকবে — প্রকাশের আগে ৪ ধাপের যাচাই শেষ করতে হবে।</p>
            <form method="POST" action="{{ route('admin.prospects.convert', $prospect) }}" class="mt-2 space-y-2">
                @csrf
                <input type="email" name="owner_email" placeholder="বক্তা অ্যাকাউন্টের ইমেইল (থাকলে)" class="w-full rounded-md border border-line px-3 py-2">
                <p class="text-xs text-stone-500">মালিকের ইমেইল দিলে যাচাই আবেদনও তৈরি হবে। না দিলে পরে বক্তা পাতা থেকে মালিক যুক্ত করা যাবে।</p>
                <button type="submit" class="btn-primary btn-sm" {{ $prospect->status !== 'verification_in_progress' ? 'disabled' : '' }}>খসড়া বক্তা তৈরি করুন</button>
            </form>
        @endif
    </div>

    <div class="rounded-lg border border-line bg-white p-5 lg:col-span-2">
        <h2 class="font-semibold text-emerald-900">তথ্য হালনাগাদ</h2>
        <form method="POST" action="{{ route('admin.prospects.update', $prospect) }}" class="mt-3 grid gap-2 md:grid-cols-2">
            @csrf
            <input type="text" name="name" value="{{ old('name', $prospect->name) }}" required placeholder="নাম *" class="rounded-md border border-line px-3 py-2">
            <input type="text" name="name_en" value="{{ old('name_en', $prospect->name_en) }}" placeholder="English name" class="rounded-md border border-line px-3 py-2">
            <input type="text" name="base_location" value="{{ old('base_location', $prospect->base_location) }}" placeholder="ভিত্তি/এলাকা" class="rounded-md border border-line px-3 py-2">
            <select name="district_id" class="rounded-md border border-line px-3 py-2">
                <option value="">জেলা বাছুন</option>
                @foreach($districts ?? [] as $district)
                    <option value="{{ $district->id }}" @selected(old('district_id', $prospect->district_id) == $district->id)>{{ $district->label() }}</option>
                @endforeach
            </select>
            <input type="text" name="topics_text" value="{{ old('topics_text', implode(', ', $prospect->topics ?? [])) }}" placeholder="বিষয় (কমা দিয়ে আলাদা করুন)" class="rounded-md border border-line px-3 py-2 md:col-span-2">
            <input type="text" name="contact_route" value="{{ old('contact_route', $prospect->contact_route) }}" placeholder="যোগাযোগের রাস্তা" class="rounded-md border border-line px-3 py-2">
            <select name="contact_route_status" class="rounded-md border border-line px-3 py-2">
                @foreach(\App\Models\Prospect::CONTACT_ROUTE_STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected($prospect->contact_route_status === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <input type="email" name="email" value="{{ old('email', $prospect->email) }}" placeholder="প্রকাশিত ইমেইল" class="rounded-md border border-line px-3 py-2">
            <input type="url" name="facebook_url" value="{{ old('facebook_url', $prospect->facebook_url) }}" placeholder="ফেসবুক লিংক" class="rounded-md border border-line px-3 py-2">
            <input type="url" name="youtube_url" value="{{ old('youtube_url', $prospect->youtube_url) }}" placeholder="ইউটিউব লিংক" class="rounded-md border border-line px-3 py-2">
            <input type="url" name="website_url" value="{{ old('website_url', $prospect->website_url) }}" placeholder="ওয়েবসাইট লিংক" class="rounded-md border border-line px-3 py-2">
            <input type="text" name="contact_route_note" value="{{ old('contact_route_note', $prospect->contact_route_note) }}" placeholder="সতর্কতা/নোট" class="rounded-md border border-line px-3 py-2 md:col-span-2">
            <textarea name="notes" rows="2" placeholder="নোট" class="rounded-md border border-line px-3 py-2 md:col-span-2">{{ old('notes', $prospect->notes) }}</textarea>
            <button type="submit" class="btn-primary btn-sm w-fit">তথ্য সংরক্ষণ করুন</button>
        </form>
    </div>

    <div class="rounded-lg border border-line bg-white p-5 lg:col-span-2">
        <h2 class="font-semibold text-emerald-900">যোগাযোগের রেকর্ড</h2>
        <form method="POST" action="{{ route('admin.prospects.contact', $prospect) }}" class="mt-3 grid gap-2 md:grid-cols-4">
            @csrf
            <input type="date" name="contacted_at" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required class="rounded-md border border-line px-3 py-2">
            <select name="channel" class="rounded-md border border-line px-3 py-2">
                @foreach(\App\Models\ProspectContactLog::CHANNELS as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <select name="outcome" class="rounded-md border border-line px-3 py-2">
                @foreach(\App\Models\ProspectContactLog::OUTCOMES as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <input type="text" name="note" placeholder="সংক্ষিপ্ত নোট (ঐচ্ছিক)" class="rounded-md border border-line px-3 py-2">
            <button type="submit" class="btn-primary btn-sm md:col-span-4 w-fit">রেকর্ড যোগ করুন</button>
        </form>
        <ul class="mt-4 space-y-2 text-sm">
            @forelse($prospect->contactLogs as $log)
                <li class="border-b border-line pb-2">{{ $log->contacted_at->format('d M Y') }} · {{ \App\Models\ProspectContactLog::CHANNELS[$log->channel] ?? $log->channel }} · {{ \App\Models\ProspectContactLog::OUTCOMES[$log->outcome] ?? $log->outcome }}@if($log->note) — {{ $log->note }}@endif @if($log->admin)<span class="text-stone-500">({{ $log->admin->name }})</span>@endif</li>
            @empty
                <li class="text-stone-500">এখনো কোনো যোগাযোগের রেকর্ড নেই।</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection

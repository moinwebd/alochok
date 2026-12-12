@extends('layouts.app')

@section('title', 'আলোচক হিসেবে যোগ দিন | আলোচক')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">আলোচক হিসেবে যোগ দিন</h1>
<p class="mt-2 max-w-2xl leading-relaxed text-stone-600">
    আবেদন করার আগে <a href="{{ route('how_verification_works') }}" class="text-emerald-800 underline">যাচাই কীভাবে হয়</a> পড়ে নিন।
    আপনার এনআইডি ও সার্টিফিকেটের ছবি শুধু অ্যাডমিন দেখবেন — এগুলো কখনো প্রকাশ করা হয় না।
    বক্তা অ্যাকাউন্টে লগইন থাকতে হবে।
</p>

@auth
@if(auth()->user()->isSpeaker())
@if(($application ?? null)?->status === 'rejected')
    <div class="mt-6 max-w-2xl rounded-lg border border-red-100 bg-red-50 px-4 py-3 text-red-900">
        <p class="text-sm font-semibold">আগের আবেদন বাতিল হয়েছিল</p>
        @if($application->rejection_reason)
            <p class="mt-1 text-sm leading-relaxed">কারণ: {{ $application->rejection_reason }}</p>
        @endif
        <p class="mt-1 text-sm leading-relaxed">কারণটি ঠিক করে আবার আবেদন করুন — আগের প্রোফাইলেই নতুন আবেদন যুক্ত হবে।</p>
    </div>
@endif
<form method="POST" action="{{ route('applications.store') }}" enctype="multipart/form-data" class="mt-6 max-w-2xl rounded-lg border border-line bg-white p-6">
    @csrf
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="name" class="text-sm font-semibold">নাম *</label>
            <input id="name" type="text" name="name" required value="{{ old('name', $speaker->name ?? auth()->user()->name) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="name_en" class="text-sm font-semibold">নাম (ইংরেজি)</label>
            <input id="name_en" type="text" name="name_en" value="{{ old('name_en', $speaker->name_en ?? '') }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="category" class="text-sm font-semibold">ক্যাটাগরি *</label>
            <select id="category" name="category" class="mt-1 w-full rounded-md border border-line px-3 py-2">
                @foreach(\App\Models\Speaker::CATEGORIES as $key => $label)
                    <option value="{{ $key }}" @selected(old('category', $speaker->category ?? 'islamic') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="designation" class="text-sm font-semibold">পদবি</label>
            <input id="designation" type="text" name="designation" value="{{ old('designation', $speaker->designation ?? '') }}" class="mt-1 w-full rounded-md border border-line px-3 py-2" placeholder="যেমন: খতিব, শিক্ষক">
        </div>
        <div>
            <label for="institution" class="text-sm font-semibold">বর্তমান প্রতিষ্ঠান</label>
            <input id="institution" type="text" name="institution" value="{{ old('institution', $speaker->institution ?? '') }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="district_id" class="text-sm font-semibold">জেলা</label>
            <select id="district_id" name="district_id" class="mt-1 w-full rounded-md border border-line px-3 py-2">
                <option value="">জেলা বেছে নিন</option>
                @foreach($districts ?? [] as $district)
                    <option value="{{ $district->id }}" @selected((int) old('district_id', $speaker->district_id ?? 0) === $district->id)>{{ $district->label() }}@if($district->division) · {{ $district->division->label() }}@endif</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="education_degree" class="text-sm font-semibold">সর্বোচ্চ ডিগ্রি</label>
            <input id="education_degree" type="text" name="education_degree" value="{{ old('education_degree', $speaker->education[0]['degree'] ?? '') }}" class="mt-1 w-full rounded-md border border-line px-3 py-2" placeholder="যেমন: দাওরা হাদিস">
        </div>
        <div>
            <label for="education_institution" class="text-sm font-semibold">ডিগ্রির প্রতিষ্ঠান</label>
            <input id="education_institution" type="text" name="education_institution" value="{{ old('education_institution', $speaker->education[0]['institution'] ?? '') }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="demo_video_url" class="text-sm font-semibold">ডেমো ভিডিও লিংক (ইউটিউব)</label>
            <input id="demo_video_url" type="url" name="demo_video_url" value="{{ old('demo_video_url', $speaker->demo_video_url ?? '') }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="facebook_url" class="text-sm font-semibold">ফেসবুক পেজ লিংক</label>
            <input id="facebook_url" type="url" name="facebook_url" value="{{ old('facebook_url', $speaker->facebook_url ?? '') }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="youtube_url" class="text-sm font-semibold">ইউটিউব চ্যানেল লিংক</label>
            <input id="youtube_url" type="url" name="youtube_url" value="{{ old('youtube_url', $speaker->youtube_url ?? '') }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
    </div>
    <div class="mt-4">
        <span class="text-sm font-semibold">বিষয়</span>
        <p class="mt-1 text-xs text-stone-500">আপনার ক্যাটাগরির বিষয়গুলো বেছে নিন।</p>
        @foreach(\App\Models\Speaker::TOPICS_BY_CATEGORY as $categoryKey => $topics)
            <p class="mt-3 text-xs font-bold tracking-wide text-stone-500 uppercase">{{ \App\Models\Speaker::CATEGORIES[$categoryKey] }}</p>
            <div class="mt-1 flex flex-wrap gap-2">
                @foreach($topics as $key => $label)
                    <label class="rounded-full border border-line px-3 py-1 text-sm"><input type="checkbox" name="topics[]" value="{{ $key }}" @checked(in_array($key, old('topics', $speaker->topics ?? []))) class="mr-1"> {{ $label }}</label>
                @endforeach
            </div>
        @endforeach
    </div>
    <div class="mt-4">
        <label for="bio" class="text-sm font-semibold">নিজের সম্পর্কে</label>
        <textarea id="bio" name="bio" rows="4" class="mt-1 w-full rounded-md border border-line px-3 py-2">{{ old('bio', $speaker->bio ?? '') }}</textarea>
    </div>
    <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <div>
            <label for="reference_1_name" class="text-sm font-semibold">রেফারেন্স ১ — নাম</label>
            <input id="reference_1_name" type="text" name="reference_1_name" class="mt-1 w-full rounded-md border border-line px-3 py-2">
            <label for="reference_1_phone" class="mt-2 block text-sm">ফোন</label>
            <input id="reference_1_phone" type="text" name="reference_1_phone" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="reference_2_name" class="text-sm font-semibold">রেফারেন্স ২ — নাম</label>
            <input id="reference_2_name" type="text" name="reference_2_name" class="mt-1 w-full rounded-md border border-line px-3 py-2">
            <label for="reference_2_phone" class="mt-2 block text-sm">ফোন</label>
            <input id="reference_2_phone" type="text" name="reference_2_phone" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
    </div>
    <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <div>
            <label for="nid_document" class="text-sm font-semibold">এনআইডি / পরিচয়পত্রের ছবি (শুধু অ্যাডমিন দেখবেন)</label>
            <input id="nid_document" type="file" name="nid_document" accept=".jpg,.jpeg,.png,.pdf" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="certificate_document" class="text-sm font-semibold">সার্টিফিকেটের ছবি (শুধু অ্যাডমিন দেখবেন)</label>
            <input id="certificate_document" type="file" name="certificate_document" accept=".jpg,.jpeg,.png,.pdf" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
    </div>
    <p class="mt-3 text-xs text-stone-500">ভুয়া তথ্য দিলে প্রোফাইল স্থায়ীভাবে বাতিল হবে — এই নিয়ম আবেদনের সঙ্গেই জানানো হলো।</p>
    <button type="submit" class="btn-primary mt-4">আবেদন জমা দিন</button>
</form>
@else
    <div class="mt-6 max-w-2xl rounded-lg border border-line bg-white p-6">
        <p class="text-stone-600">আবেদন করতে বক্তা অ্যাকাউন্ট দরকার। আপনার অ্যাকাউন্টটি আয়োজক হিসেবে তৈরি হয়েছে। বক্তা অ্যাকাউন্ট দিয়ে লগইন করুন, অথবা নতুন করে বক্তা হিসেবে নিবন্ধন করুন।</p>
        <a href="{{ route('register') }}" class="btn-primary mt-3 inline-block">বক্তা হিসেবে নিবন্ধন করুন</a>
    </div>
@endif
@else
    <div class="mt-6 max-w-2xl rounded-lg border border-line bg-white p-6">
        <p class="text-stone-600">আবেদন করতে প্রথমে লগইন করুন।</p>
        <a href="{{ route('login') }}" class="btn-primary mt-3 inline-block">লগইন করুন</a>
    </div>
@endauth
@endsection

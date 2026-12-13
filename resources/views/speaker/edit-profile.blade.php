@extends('layouts.dashboard')

@section('title', 'প্রোফাইল সম্পাদনা | আলোচক')
@section('page_title', 'আমার প্রোফাইল')
@section('dashboard_area', 'speaker')
@section('content')
<x-speaker.page-header
    title="প্রোফাইল সম্পাদনা"
    subtitle="পাবলিক প্রোফাইলে যা দেখা যাবে, তা এখান থেকে হালনাগাদ করুন।" />

@include('speaker.partials.profile-selector', ['selectorAction' => route('speaker.profile.edit')])
<div class="speaker-alert mt-4 max-w-3xl text-sm">
    নাম পরিবর্তন করা যায় না — নাম বদলাতে অ্যাডমিনের সঙ্গে যোগাযোগ করুন।
    ক্যাটাগরি: <strong>{{ $speaker->categoryLabel() }}</strong> — যাচাইয়ের পর ক্যাটাগরি নিজে বদলানো যায় না; বদলাতে হলে অ্যাডমিনের সঙ্গে যোগাযোগ করুন।
</div>
@php $isAssistant = auth()->check() && auth()->user()->assistsSpeaker($speaker); @endphp
@if($isAssistant)
<div class="speaker-alert mt-4 max-w-3xl text-sm">
    আপনি এই প্রোফাইলের সহকারী — ক্যালেন্ডার, বুকিং ও চ্যাট চালাতে পারবেন। পদবি, প্রতিষ্ঠান, শিক্ষা, বিষয়, লিংক, ছবি, ফি ও হোয়াটসঅ্যাপ শুধু বক্তা নিজে বদলাতে পারেন, তাই সেগুলো এখানে দেখানো হয়নি।
</div>
@endif
<form method="POST" action="{{ route('speaker.profile.update') }}" enctype="multipart/form-data" class="mt-6 max-w-3xl space-y-6">
    @csrf
        <section class="speaker-section" aria-label="পরিচিতি ও প্রতিষ্ঠান">
        <h2 class="speaker-section-title">পরিচিতি ও প্রতিষ্ঠান</h2>
            <p class="speaker-section-note">পদবি, বর্তমান প্রতিষ্ঠান, জেলা ও অভিজ্ঞতা।</p>
        <div class="grid gap-4 sm:grid-cols-2">
@unless($isAssistant)
<div>
            <label for="designation" class="speaker-label">পদবি</label>
            <input id="designation" type="text" name="designation" value="{{ old('designation', $speaker->designation) }}" class="speaker-input">
        </div>
        <div>
            <label for="institution" class="speaker-label">বর্তমান প্রতিষ্ঠান</label>
            <input id="institution" type="text" name="institution" value="{{ old('institution', $speaker->institution) }}" class="speaker-input">
        </div>
@endunless
        <div>
            <label for="district_id" class="speaker-label">জেলা</label>
            <select id="district_id" name="district_id" class="speaker-input">
                <option value="">জেলা বেছে নিন</option>
                @foreach($districts ?? [] as $district)
                    <option value="{{ $district->id }}" @selected((int) old('district_id', $speaker->district_id ?? 0) === $district->id)>{{ $district->label() }}@if($district->division) · {{ $district->division->label() }}@endif</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="experience_years" class="speaker-label">অভিজ্ঞতা (বছর)</label>
            <input id="experience_years" type="number" name="experience_years" min="0" max="80" value="{{ old('experience_years', $speaker->experience_years) }}" class="speaker-input">
        </div>
        </div>
    </section>
    @unless($isAssistant)
    <section class="speaker-section" aria-label="শিক্ষাগত যোগ্যতা">
        <h2 class="speaker-section-title">শিক্ষাগত যোগ্যতা</h2>
        <div class="grid gap-4 sm:grid-cols-2">
        @php
            // Spare blank row only while there is room: at the
            // 10-degree maximum an extra row would deadlock saving.
            $existingEducation = $speaker->education ?? [];
            $educationRows = old('education_rows', count($existingEducation) < 10
                ? array_merge($existingEducation, [['degree' => '', 'institution' => '']])
                : $existingEducation);
        @endphp
        <div class="sm:col-span-2">
            <span class="speaker-label">শিক্ষাগত যোগ্যতা</span>
            <p class="speaker-help">প্রতিটি ডিগ্রির জন্য একটি সারি। খালি সারি সংরক্ষণ হবে না; কোনো ডিগ্রি মুছতে তার সারি খালি করে দিন।</p>
            @foreach($educationRows as $i => $row)
            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                <div>
                    <label for="education_rows_{{ $i }}_degree" class="text-sm">ডিগ্রি {{ $i + 1 }}</label>
                    <input id="education_rows_{{ $i }}_degree" type="text" name="education_rows[{{ $i }}][degree]" value="{{ $row['degree'] ?? '' }}" class="speaker-input">
                </div>
                <div>
                    <label for="education_rows_{{ $i }}_institution" class="text-sm">শিক্ষাপ্রতিষ্ঠান {{ $i + 1 }}</label>
                    <input id="education_rows_{{ $i }}_institution" type="text" name="education_rows[{{ $i }}][institution]" value="{{ $row['institution'] ?? '' }}" class="speaker-input">
                </div>
            </div>
            @endforeach
        </div>
        </div>
    </section>
    @endunless
    <section class="speaker-section" aria-label="ফি ও প্রাপ্যতা">
        <h2 class="speaker-section-title">ফি ও প্রাপ্যতা</h2>
            <p class="speaker-section-note">ফি-এর ধরন ও অঙ্ক, আর অনলাইন/একদিনে একাধিক অনুষ্ঠানের সুযোগ।</p>
        <div class="grid gap-4 sm:grid-cols-2">
        @unless($isAssistant)
        <div>
            <label for="fee_type" class="speaker-label">ফি</label>
            <select id="fee_type" name="fee_type" class="speaker-input">
                <option value="" @selected(old('fee_type', $speaker->fee_type) === null || old('fee_type', $speaker->fee_type) === '')>ফি-এর ধরন বেছে নিন</option>
                @foreach(['free' => 'ফ্রি', 'fixed' => 'নির্ধারিত ফি', 'negotiable' => 'আলোচনাসাপেক্ষ'] as $k => $v)
                    <option value="{{ $k }}" @selected(old('fee_type', $speaker->fee_type) === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="fee_online" class="speaker-label">অনলাইন ফি (টাকা)</label>
            <input id="fee_online" type="number" name="fee_online" min="0" max="10000000" value="{{ old('fee_online', $speaker->fee_online) }}" class="speaker-input">
        </div>
        <div>
            <label for="fee_inperson" class="speaker-label">সরাসরি ফি (টাকা)</label>
            <input id="fee_inperson" type="number" name="fee_inperson" min="0" max="10000000" value="{{ old('fee_inperson', $speaker->fee_inperson) }}" class="speaker-input">
        </div>
        @endunless
        <div class="flex flex-col gap-2 text-sm">
            <label class="flex items-center gap-2"><input type="checkbox" name="online_available" value="1" @checked(session()->hasOldInput() ? old('online_available') : $speaker->online_available)> অনলাইনে আলোচনা করি</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="allow_multiple_per_day" value="1" @checked(session()->hasOldInput() ? old('allow_multiple_per_day') : $speaker->allow_multiple_per_day)> এক দিনে একাধিক অনুষ্ঠান করতে পারি</label>
            <label class="flex items-center gap-2">এক দিনে সর্বোচ্চ অনুষ্ঠান
                <input type="number" name="max_bookings_per_day" min="2" max="10" value="{{ old('max_bookings_per_day', $speaker->allow_multiple_per_day ? $speaker->effectiveDailyCap() : 3) }}" class="speaker-input w-24">
            </label>
            <span class="text-stone-500">একাধিক অনুষ্ঠান চালু থাকলে এই সংখ্যা পর্যন্ত নিশ্চিত বুকিং একই দিনে হতে পারবে।</span>
        </div>
        </div>
    </section>
    @unless($isAssistant)
    <section class="speaker-section" aria-label="লিংক ও ডেমো">
        <h2 class="speaker-section-title">লিংক ও ডেমো</h2>
            <p class="speaker-section-note">ডেমো ভিডিও-অডিও, সোশ্যাল পেজ ও হোয়াটসঅ্যাপ।</p>
        <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="demo_video_url" class="speaker-label">ডেমো ভিডিও লিংক</label>
            <input id="demo_video_url" type="url" name="demo_video_url" value="{{ old('demo_video_url', $speaker->demo_video_url) }}" class="speaker-input">
        </div>
        <div>
            <label for="demo_video_url_2" class="speaker-label">দ্বিতীয় ডেমো ভিডিও লিংক</label>
            <input id="demo_video_url_2" type="url" name="demo_video_url_2" value="{{ old('demo_video_url_2', $speaker->demo_video_url_2) }}" class="speaker-input">
        </div>
        <div>
            <label for="demo_audio_url" class="speaker-label">ডেমো অডিও লিংক</label>
            <input id="demo_audio_url" type="url" name="demo_audio_url" value="{{ old('demo_audio_url', $speaker->demo_audio_url) }}" class="speaker-input">
        </div>
        <div>
            <label for="facebook_url" class="speaker-label">ফেসবুক পেজ</label>
            <input id="facebook_url" type="url" name="facebook_url" value="{{ old('facebook_url', $speaker->facebook_url) }}" class="speaker-input">
        </div>
        <div>
            <label for="youtube_url" class="speaker-label">ইউটিউব চ্যানেল</label>
            <input id="youtube_url" type="url" name="youtube_url" value="{{ old('youtube_url', $speaker->youtube_url) }}" class="speaker-input">
        </div>
        <div>
            <label for="whatsapp_number" class="speaker-label">হোয়াটসঅ্যাপ নম্বর</label>
            <input id="whatsapp_number" type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $speaker->whatsapp_number) }}" class="speaker-input">
            <p class="speaker-help">শুধু প্রিমিয়াম প্রোফাইলে আর আপনি অনুমতি দিলে তবেই পাবলিক প্রোফাইলে দেখাবে।</p>
            <label class="mt-1 flex items-center gap-2 text-sm"><input type="checkbox" name="whatsapp_opt_in" value="1" @checked(session()->hasOldInput() ? old('whatsapp_opt_in') : $speaker->whatsapp_opt_in)> হোয়াটসঅ্যাপ বাটন দেখাতে চাই</label>
        </div>
        @if($speaker->isPremium())
        <div>
            <label for="demo_video_url_3" class="speaker-label">বাড়তি ডেমো ভিডিও ১ (প্রিমিয়াম)</label>
            <input id="demo_video_url_3" type="url" name="demo_video_url_3" value="{{ old('demo_video_url_3', $speaker->demo_video_url_3) }}" class="speaker-input">
        </div>
        <div>
            <label for="demo_video_url_4" class="speaker-label">বাড়তি ডেমো ভিডিও ২ (প্রিমিয়াম)</label>
            <input id="demo_video_url_4" type="url" name="demo_video_url_4" value="{{ old('demo_video_url_4', $speaker->demo_video_url_4) }}" class="speaker-input">
        </div>
        @endif
        </div>
    </section>
    <section class="speaker-section" aria-label="ছবি ও গ্যালারি">
        <h2 class="speaker-section-title">ছবি ও গ্যালারি</h2>
            <p class="speaker-section-note">বড় ছবি দিলে নিজে থেকেই ছোট হয়ে সংরক্ষিত হবে; গ্যালারি প্রিমিয়াম সুবিধা।</p>
        <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="gallery_images" class="speaker-label">গ্যালারি ছবি (প্রিমিয়াম, সর্বোচ্চ ৪টি)</label>
            <input id="gallery_images" type="file" name="gallery_images[]" multiple accept="image/jpeg,image/png,image/webp" class="speaker-input">
            <p class="speaker-help">এখন {{ count($speaker->gallery_images ?? []) }}টি আছে — সব মিলিয়ে ৪টির বেশি তোলা যাবে না।</p>
        </div>
        @if(! empty($speaker->gallery_images))
        <div>
            <span class="speaker-label">গ্যালারির ছবি সরান</span>
            @unless($speaker->isPremium())
                <p class="speaker-help">প্রিমিয়াম মেয়াদ শেষ হলেও নিজের ছবি সরানো যায়।</p>
            @endunless
            @foreach($speaker->gallery_images ?? [] as $image)
                <label class="mt-2 flex items-center gap-2 text-sm">
                    <img src="{{ \Illuminate\Support\Facades\Storage::url($image) }}" alt="" class="h-12 w-12 rounded object-cover">
                    <input type="checkbox" name="remove_gallery[]" value="{{ $image }}" @checked(in_array($image, old('remove_gallery', [])))> এই ছবিটি সরান
                </label>
            @endforeach
        </div>
        @endif
        <div>
            <label for="photo" class="speaker-label">প্রোফাইল ছবি</label>
            <input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-preview-for="photo" class="speaker-input">
            <img data-preview-img="photo" alt="" class="mt-2 hidden h-24 w-24 rounded-full object-cover">
            @if($speaker->photo_path)
                <img src="{{ \Illuminate\Support\Facades\Storage::url($speaker->photo_path) }}" alt="বর্তমান ছবি" class="mt-2 h-24 w-24 rounded-full object-cover">
                <label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_photo" value="1" @checked(old('remove_photo'))> বর্তমান ছবিটি সরিয়ে ফেলুন</label>
                <p class="speaker-help">নতুন ছবি তুললে সেটিই বসবে; সরানোর ঘরে টিক দিলে ছবি মুছে যাবে।</p>
            @endif
        </div>
        </div>
    </section>
    @endunless
    <section class="speaker-section" aria-label="বিষয় ও জীবনী">
        <h2 class="speaker-section-title">বিষয় ও জীবনী</h2>
            <p class="speaker-section-note">যে বিষয়ে আলোচনা করেন এবং নিজের সম্পর্কে সংক্ষিপ্ত পরিচিতি।</p>
        @unless($isAssistant)
        <div>
            <span class="speaker-label">বিষয়</span>
        <div class="mt-1 flex flex-wrap gap-2">
            @foreach(\App\Models\Speaker::topicsForCategory($speaker->category ?? 'islamic') as $key => $label)
                <label class="rounded-full border border-line px-3 py-1 text-sm"><input type="checkbox" name="topics[]" value="{{ $key }}" @checked(in_array($key, session()->hasOldInput() ? (old('topics') ?? []) : ($speaker->topics ?? []))) class="mr-1"> {{ $label }}</label>
            @endforeach
        </div>
    </div>
        @endunless
        <div class="mt-5">
            <label for="bio" class="speaker-label">নিজের সম্পর্কে</label>
        <textarea id="bio" name="bio" rows="4" class="speaker-input">{{ old('bio', $speaker->bio) }}</textarea>
    </div>
    </section>
    <div class="flex flex-wrap gap-2">
        <button type="submit" class="btn-primary">সংরক্ষণ করুন</button>
        <a href="{{ route('speaker.dashboard') }}" class="btn-outline">ফিরুন</a>
    </div>
</form>
@endsection

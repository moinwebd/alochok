@extends('layouts.dashboard')

@section('title', 'প্রোফাইল সম্পাদনা | আলোচক')
@section('page_title', 'আমার প্রোফাইল')
@section('dashboard_area', 'speaker')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">প্রোফাইল সম্পাদনা</h1>
@include('speaker.partials.profile-selector')
<p class="mt-1 text-sm text-stone-600">নাম পরিবর্তন করা যায় না — নাম বদলাতে অ্যাডমিনের সঙ্গে যোগাযোগ করুন।</p>
<p class="mt-1 text-sm text-stone-600">ক্যাটাগরি: <strong>{{ $speaker->categoryLabel() }}</strong> — যাচাইয়ের পর ক্যাটাগরি নিজে বদলানো যায় না; বদলাতে হলে অ্যাডমিনের সঙ্গে যোগাযোগ করুন।</p>
<form method="POST" action="{{ route('speaker.profile.update') }}" enctype="multipart/form-data" class="mt-5 max-w-2xl rounded-lg border border-line bg-white p-6">
    @csrf
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="designation" class="text-sm font-semibold">পদবি</label>
            <input id="designation" type="text" name="designation" value="{{ old('designation', $speaker->designation) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="designation_en" class="text-sm font-semibold">পদবি (ইংরেজি)</label>
            <input id="designation_en" type="text" name="designation_en" value="{{ old('designation_en', $speaker->designation_en) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="institution" class="text-sm font-semibold">বর্তমান প্রতিষ্ঠান</label>
            <input id="institution" type="text" name="institution" value="{{ old('institution', $speaker->institution) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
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
            <label for="experience_years" class="text-sm font-semibold">অভিজ্ঞতা (বছর)</label>
            <input id="experience_years" type="number" name="experience_years" min="0" max="80" value="{{ old('experience_years', $speaker->experience_years) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        @php
            // Spare blank row only while there is room: at the
            // 10-degree maximum an extra row would deadlock saving.
            $existingEducation = $speaker->education ?? [];
            $educationRows = old('education_rows', count($existingEducation) < 10
                ? array_merge($existingEducation, [['degree' => '', 'institution' => '']])
                : $existingEducation);
        @endphp
        <div class="sm:col-span-2">
            <span class="text-sm font-semibold">শিক্ষাগত যোগ্যতা</span>
            <p class="mt-1 text-xs text-stone-500">প্রতিটি ডিগ্রির জন্য একটি সারি। খালি সারি সংরক্ষণ হবে না; কোনো ডিগ্রি মুছতে তার সারি খালি করে দিন।</p>
            @foreach($educationRows as $i => $row)
            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                <div>
                    <label for="education_rows_{{ $i }}_degree" class="text-sm">ডিগ্রি {{ $i + 1 }}</label>
                    <input id="education_rows_{{ $i }}_degree" type="text" name="education_rows[{{ $i }}][degree]" value="{{ $row['degree'] ?? '' }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
                </div>
                <div>
                    <label for="education_rows_{{ $i }}_institution" class="text-sm">শিক্ষাপ্রতিষ্ঠান {{ $i + 1 }}</label>
                    <input id="education_rows_{{ $i }}_institution" type="text" name="education_rows[{{ $i }}][institution]" value="{{ $row['institution'] ?? '' }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
                </div>
            </div>
            @endforeach
        </div>
        <div>
            <label for="fee_type" class="text-sm font-semibold">ফি</label>
            <select id="fee_type" name="fee_type" class="mt-1 w-full rounded-md border border-line px-3 py-2">
                <option value="" @selected(old('fee_type', $speaker->fee_type) === null || old('fee_type', $speaker->fee_type) === '')>ফি-এর ধরন বেছে নিন</option>
                @foreach(['free' => 'ফ্রি', 'fixed' => 'নির্ধারিত ফি', 'negotiable' => 'আলোচনাসাপেক্ষ'] as $k => $v)
                    <option value="{{ $k }}" @selected(old('fee_type', $speaker->fee_type) === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="fee_online" class="text-sm font-semibold">অনলাইন ফি (টাকা)</label>
            <input id="fee_online" type="number" name="fee_online" min="0" max="10000000" value="{{ old('fee_online', $speaker->fee_online) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="fee_inperson" class="text-sm font-semibold">সরাসরি ফি (টাকা)</label>
            <input id="fee_inperson" type="number" name="fee_inperson" min="0" max="10000000" value="{{ old('fee_inperson', $speaker->fee_inperson) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="demo_video_url" class="text-sm font-semibold">ডেমো ভিডিও লিংক</label>
            <input id="demo_video_url" type="url" name="demo_video_url" value="{{ old('demo_video_url', $speaker->demo_video_url) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="demo_video_url_2" class="text-sm font-semibold">দ্বিতীয় ডেমো ভিডিও লিংক</label>
            <input id="demo_video_url_2" type="url" name="demo_video_url_2" value="{{ old('demo_video_url_2', $speaker->demo_video_url_2) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="demo_audio_url" class="text-sm font-semibold">ডেমো অডিও লিংক</label>
            <input id="demo_audio_url" type="url" name="demo_audio_url" value="{{ old('demo_audio_url', $speaker->demo_audio_url) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="facebook_url" class="text-sm font-semibold">ফেসবুক পেজ</label>
            <input id="facebook_url" type="url" name="facebook_url" value="{{ old('facebook_url', $speaker->facebook_url) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="youtube_url" class="text-sm font-semibold">ইউটিউব চ্যানেল</label>
            <input id="youtube_url" type="url" name="youtube_url" value="{{ old('youtube_url', $speaker->youtube_url) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="whatsapp_number" class="text-sm font-semibold">হোয়াটসঅ্যাপ নম্বর</label>
            <input id="whatsapp_number" type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $speaker->whatsapp_number) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
            <p class="mt-1 text-xs text-stone-500">শুধু প্রিমিয়াম প্রোফাইলে আর আপনি অনুমতি দিলে তবেই পাবলিক প্রোফাইলে দেখাবে।</p>
            <label class="mt-1 flex items-center gap-2 text-sm"><input type="checkbox" name="whatsapp_opt_in" value="1" @checked(session()->hasOldInput() ? old('whatsapp_opt_in') : $speaker->whatsapp_opt_in)> হোয়াটসঅ্যাপ বাটন দেখাতে চাই</label>
        </div>
        @if($speaker->isPremium())
        <div>
            <label for="demo_video_url_3" class="text-sm font-semibold">বাড়তি ডেমো ভিডিও ১ (প্রিমিয়াম)</label>
            <input id="demo_video_url_3" type="url" name="demo_video_url_3" value="{{ old('demo_video_url_3', $speaker->demo_video_url_3) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="demo_video_url_4" class="text-sm font-semibold">বাড়তি ডেমো ভিডিও ২ (প্রিমিয়াম)</label>
            <input id="demo_video_url_4" type="url" name="demo_video_url_4" value="{{ old('demo_video_url_4', $speaker->demo_video_url_4) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="gallery_images" class="text-sm font-semibold">গ্যালারি ছবি (প্রিমিয়াম, সর্বোচ্চ ৪টি, প্রতিটি ≤200KB)</label>
            <input id="gallery_images" type="file" name="gallery_images[]" multiple accept="image/jpeg,image/png,image/webp" class="mt-1 w-full rounded-md border border-line px-3 py-2">
            <p class="mt-1 text-xs text-stone-500">এখন {{ count($speaker->gallery_images ?? []) }}টি আছে — সব মিলিয়ে ৪টির বেশি তোলা যাবে না।</p>
        </div>
        @endif
        @if(! empty($speaker->gallery_images))
        <div>
            <span class="text-sm font-semibold">গ্যালারির ছবি সরান</span>
            @unless($speaker->isPremium())
                <p class="mt-1 text-xs text-stone-500">প্রিমিয়াম মেয়াদ শেষ হলেও নিজের ছবি সরানো যায়।</p>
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
            <label for="photo" class="text-sm font-semibold">ছবি (সর্বোচ্চ ২০০KB)</label>
            <input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-preview-for="photo" class="mt-1 w-full rounded-md border border-line px-3 py-2">
            <img data-preview-img="photo" alt="" class="mt-2 hidden h-24 w-24 rounded-full object-cover">
            @if($speaker->photo_path)
                <img src="{{ \Illuminate\Support\Facades\Storage::url($speaker->photo_path) }}" alt="বর্তমান ছবি" class="mt-2 h-24 w-24 rounded-full object-cover">
                <label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_photo" value="1" @checked(old('remove_photo'))> বর্তমান ছবিটি সরিয়ে ফেলুন</label>
                <p class="mt-1 text-xs text-stone-500">নতুন ছবি তুললে সেটিই বসবে; সরানোর ঘরে টিক দিলে ছবি মুছে যাবে।</p>
            @endif
        </div>
        <div class="flex flex-col gap-2 text-sm">
            <label class="flex items-center gap-2"><input type="checkbox" name="online_available" value="1" @checked(session()->hasOldInput() ? old('online_available') : $speaker->online_available)> অনলাইনে আলোচনা করি</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="allow_multiple_per_day" value="1" @checked(session()->hasOldInput() ? old('allow_multiple_per_day') : $speaker->allow_multiple_per_day)> এক দিনে একাধিক অনুষ্ঠান করতে পারি</label>
        </div>
    </div>
    <div class="mt-4">
        <span class="text-sm font-semibold">বিষয়</span>
        <div class="mt-1 flex flex-wrap gap-2">
            @foreach(\App\Models\Speaker::topicsForCategory($speaker->category ?? 'islamic') as $key => $label)
                <label class="rounded-full border border-line px-3 py-1 text-sm"><input type="checkbox" name="topics[]" value="{{ $key }}" @checked(in_array($key, session()->hasOldInput() ? (old('topics') ?? []) : ($speaker->topics ?? []))) class="mr-1"> {{ $label }}</label>
            @endforeach
        </div>
    </div>
    <div class="mt-4">
        <label for="bio" class="text-sm font-semibold">নিজের সম্পর্কে</label>
        <textarea id="bio" name="bio" rows="4" class="mt-1 w-full rounded-md border border-line px-3 py-2">{{ old('bio', $speaker->bio) }}</textarea>
    </div>
    <div class="mt-4">
        <label for="bio_en" class="text-sm font-semibold">নিজের সম্পর্কে (ইংরেজি)</label>
        <textarea id="bio_en" name="bio_en" rows="4" class="mt-1 w-full rounded-md border border-line px-3 py-2">{{ old('bio_en', $speaker->bio_en) }}</textarea>
    </div>
    <button type="submit" class="btn-primary mt-4">সংরক্ষণ করুন</button>
    <a href="{{ route('speaker.dashboard') }}" class="btn-outline mt-4 inline-block">ফিরুন</a>
</form>
@endsection

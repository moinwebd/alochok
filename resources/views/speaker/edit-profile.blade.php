@extends('layouts.app')

@section('title', 'প্রোফাইল সম্পাদনা | আলোচক')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">প্রোফাইল সম্পাদনা</h1>
<p class="mt-1 text-sm text-stone-600">নাম পরিবর্তন করা যায় না — নাম বদলাতে অ্যাডমিনের সঙ্গে যোগাযোগ করুন।</p>
<form method="POST" action="{{ route('speaker.profile.update') }}" enctype="multipart/form-data" class="mt-5 max-w-2xl rounded-lg border border-line bg-white p-6">
    @csrf
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="designation" class="text-sm font-semibold">পদবি</label>
            <input id="designation" type="text" name="designation" value="{{ old('designation', $speaker->designation) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="institution" class="text-sm font-semibold">বর্তমান প্রতিষ্ঠান</label>
            <input id="institution" type="text" name="institution" value="{{ old('institution', $speaker->institution) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="fee_type" class="text-sm font-semibold">ফি</label>
            <select id="fee_type" name="fee_type" class="mt-1 w-full rounded-md border border-line px-3 py-2">
                @foreach(['free' => 'ফ্রি', 'fixed' => 'নির্ধারিত ফি', 'negotiable' => 'আলোচনাসাপেক্ষ'] as $k => $v)
                    <option value="{{ $k }}" @selected($speaker->fee_type === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="fee_online" class="text-sm font-semibold">অনলাইন ফি (টাকা)</label>
            <input id="fee_online" type="number" name="fee_online" min="0" value="{{ old('fee_online', $speaker->fee_online) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="fee_inperson" class="text-sm font-semibold">সরাসরি ফি (টাকা)</label>
            <input id="fee_inperson" type="number" name="fee_inperson" min="0" value="{{ old('fee_inperson', $speaker->fee_inperson) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="demo_video_url" class="text-sm font-semibold">ডেমো ভিডিও লিংক</label>
            <input id="demo_video_url" type="url" name="demo_video_url" value="{{ old('demo_video_url', $speaker->demo_video_url) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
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
            <label for="photo" class="text-sm font-semibold">ছবি (সর্বোচ্চ ২০০KB)</label>
            <input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-preview-for="photo" class="mt-1 w-full rounded-md border border-line px-3 py-2">
            <img data-preview-img="photo" alt="" class="mt-2 hidden h-24 w-24 rounded-full object-cover">
        </div>
        <div class="flex flex-col gap-2 text-sm">
            <label class="flex items-center gap-2"><input type="checkbox" name="online_available" value="1" @checked($speaker->online_available)> অনলাইনে আলোচনা করি</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="allow_multiple_per_day" value="1" @checked($speaker->allow_multiple_per_day)> এক দিনে একাধিক অনুষ্ঠান করতে পারি</label>
        </div>
    </div>
    <div class="mt-4">
        <span class="text-sm font-semibold">বিষয়</span>
        <div class="mt-1 flex flex-wrap gap-2">
            @foreach(\App\Models\Speaker::TOPICS as $key => $label)
                <label class="rounded-full border border-line px-3 py-1 text-sm"><input type="checkbox" name="topics[]" value="{{ $key }}" @checked(in_array($key, $speaker->topics ?? [])) class="mr-1"> {{ $label }}</label>
            @endforeach
        </div>
    </div>
    <div class="mt-4">
        <label for="bio" class="text-sm font-semibold">নিজের সম্পর্কে</label>
        <textarea id="bio" name="bio" rows="4" class="mt-1 w-full rounded-md border border-line px-3 py-2">{{ old('bio', $speaker->bio) }}</textarea>
    </div>
    <button type="submit" class="btn-primary mt-4">সংরক্ষণ করুন</button>
    <a href="{{ route('speaker.dashboard') }}" class="btn-outline mt-4 inline-block">ফিরুন</a>
</form>
@endsection

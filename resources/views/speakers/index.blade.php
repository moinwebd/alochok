@extends('layouts.app')

@section('title', 'বক্তাদের তালিকা | আলোচক')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">বক্তাদের তালিকা</h1>
<p class="mt-1 text-stone-600">সবাই যাচাইকৃত। নাম, বিষয়, জেলা, ফি বা তারিখ ধরে ছাঁকুন।</p>

@include('partials.ad-slot', ['slot' => 'speaker-list-top'])

<form method="GET" action="{{ route('speakers.index') }}" class="mt-5 rounded-lg border border-line bg-white p-4">
    <div class="grid gap-3 md:grid-cols-3">
        <div>
            <label for="q" class="text-sm font-semibold">নাম দিয়ে খুঁজুন</label>
            <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="বাংলা বা ইংরেজি নাম" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="category" class="text-sm font-semibold">ক্যাটাগরি</label>
            <select id="category" name="category" class="mt-1 w-full rounded-md border border-line px-3 py-2">
                <option value="">সব ক্যাটাগরি</option>
                @foreach($categories as $key => $label)
                    <option value="{{ $key }}" @selected($category === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="topic" class="text-sm font-semibold">বিষয়</label>
            <select id="topic" name="topic" class="mt-1 w-full rounded-md border border-line px-3 py-2">
                <option value="">সব বিষয়</option>
                @foreach($topics as $key => $label)
                    <option value="{{ $key }}" @selected(request('topic') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="district" class="text-sm font-semibold">জেলা</label>
            <select id="district" name="district" class="mt-1 w-full rounded-md border border-line px-3 py-2">
                <option value="">সব জেলা</option>
                @foreach($districts as $district)
                    <option value="{{ $district->id }}" @selected((string) request('district') === (string) $district->id)>{{ $district->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="fee_type" class="text-sm font-semibold">ফি</label>
            <select id="fee_type" name="fee_type" class="mt-1 w-full rounded-md border border-line px-3 py-2">
                <option value="">সব ধরন</option>
                <option value="free" @selected(request('fee_type') === 'free')>ফ্রি</option>
                <option value="fixed" @selected(request('fee_type') === 'fixed')>নির্ধারিত ফি</option>
                <option value="negotiable" @selected(request('fee_type') === 'negotiable')>আলোচনাসাপেক্ষ</option>
            </select>
        </div>
        <div>
            <label for="date" class="text-sm font-semibold">এই তারিখে ফাঁকা</label>
            <input id="date" type="date" name="date" value="{{ is_string(request('date')) ? request('date') : '' }}" min="{{ today()->toDateString() }}" max="{{ today()->addMonths(24)->toDateString() }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="division" class="text-sm font-semibold">বিভাগ</label>
            <select id="division" name="division" class="mt-1 w-full rounded-md border border-line px-3 py-2">
                <option value="">সব বিভাগ</option>
                @foreach($divisions as $division)
                    <option value="{{ $division->id }}" @selected((string) request('division') === (string) $division->id)>{{ $division->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end">
            <label class="flex min-h-11 items-center gap-2 text-sm font-semibold"><input type="checkbox" name="online" value="1" @checked(request('online'))> শুধু অনলাইনে আলোচনা করেন</label>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="btn-primary">খুঁজুন</button>
            <a href="{{ route('speakers.index') }}" class="btn-outline">সব দেখুন</a>
        </div>
    </div>
</form>

@if($speakers->isEmpty())
    <p class="mt-8 rounded-lg border border-line bg-white p-6 text-center text-stone-600">এই ছাঁকনিতে কোনো বক্তা পাওয়া যায়নি। ছাঁকনি বদলে আবার চেষ্টা করুন।</p>
@else
    <div class="mt-6 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        @foreach($speakers as $speaker)
            @include('partials.speaker-card', ['speaker' => $speaker])
        @endforeach
    </div>
    <div class="mt-6">{{ $speakers->links() }}</div>
@endif
@endsection

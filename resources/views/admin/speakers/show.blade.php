@extends('layouts.admin')

@section('title', $speaker->name.' — অ্যাডমিন')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">{{ $speaker->name }}</h1>
<p class="mt-1 text-stone-600">{{ $speaker->designation ?? '' }} · {{ $speaker->institution ?? '' }} · {{ $speaker->district?->label() ?? '' }}</p>
<p class="mt-1 text-sm">অবস্থা: {{ __('ui.common.'.$speaker->status) }} · যাচাই: {{ $speaker->verified ? 'হ্যাঁ ('.$speaker->verified_at?->format('d M Y').')' : 'না' }} · পুনঃযাচাই: {{ $speaker->reverify_due_at?->format('d M Y') ?? '—' }}</p>

<div class="mt-5 grid gap-6 lg:grid-cols-2">
    <div class="rounded-lg border border-line bg-white p-5">
        <h2 class="font-semibold text-emerald-900">সহকারী নির্ধারণ</h2>
        <p class="text-sm text-stone-500">সহকারী বক্তার হয়ে ক্যালেন্ডার ও চ্যাট চালাতে পারবেন। সহকারীর অ্যাকাউন্ট আগে থাকতে হবে।</p>
        <form method="POST" action="{{ route('admin.speakers.assistant', $speaker) }}" class="mt-3 flex gap-2">
            @csrf
            <input type="email" name="email" value="{{ $speaker->assistant?->email }}" placeholder="সহকারীর ইমেইল" class="min-w-0 flex-1 rounded-md border border-line px-3 py-2">
            <button type="submit" class="btn-primary btn-sm">সংরক্ষণ</button>
        </form>
        <p class="mt-2 text-sm">বর্তমান সহকারী: {{ $speaker->assistant?->name ?? 'কেউ নেই' }}</p>
    </div>
    <div class="rounded-lg border border-line bg-white p-5">
        <h2 class="font-semibold text-emerald-900">ক্যাটাগরি</h2>
        <p class="text-sm text-stone-500">বর্তমান: {{ $speaker->categoryLabel() }} · বিষয়ের তালিকা ক্যাটাগরি অনুযায়ী বদলায়।</p>
        <form method="POST" action="{{ route('admin.speakers.category', $speaker) }}" class="mt-3 flex gap-2">
            @csrf
            <select name="category" class="min-w-0 flex-1 rounded-md border border-line px-3 py-2">
                @foreach(\App\Models\Speaker::CATEGORIES as $key => $label)
                    <option value="{{ $key }}" @selected($speaker->category === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-primary btn-sm">সংরক্ষণ</button>
        </form>
    </div>
    <div class="rounded-lg border border-line bg-white p-5">
        <h2 class="font-semibold text-emerald-900">বক্তার হয়ে বুকিং বসান</h2>
        <form method="POST" action="{{ route('admin.speakers.book', $speaker) }}" class="mt-3 space-y-2">
            @csrf
            <input type="email" name="organiser_email" required placeholder="আয়োজকের ইমেইল *" class="w-full rounded-md border border-line px-3 py-2">
            <input type="date" name="date" required min="{{ today()->toDateString() }}" class="w-full rounded-md border border-line px-3 py-2">
            <input type="text" name="district" placeholder="জেলা" class="w-full rounded-md border border-line px-3 py-2">
            <button type="submit" class="btn-primary btn-sm">বুকিং বসান ও নিশ্চিত করুন</button>
        </form>
    </div>
    <div class="rounded-lg border border-line bg-white p-5">
        <h2 class="font-semibold text-emerald-900">পুরোনো বুকড তারিখ তুলুন</h2>
        <form method="POST" action="{{ route('admin.speakers.import', $speaker) }}" class="mt-3">
            @csrf
            <input type="text" name="district" placeholder="জেলা (ঐচ্ছিক)" class="w-full rounded-md border border-line px-3 py-2">
            <textarea name="dates" rows="4" required placeholder="2026-12-20&#10;2026-12-25" class="mt-2 w-full rounded-md border border-line px-3 py-2 font-mono text-sm"></textarea>
            <button type="submit" class="btn-primary btn-sm mt-2">তুলুন</button>
        </form>
    </div>
    <div class="rounded-lg border border-line bg-white p-5">
        <h2 class="font-semibold text-emerald-900">বিপদজনক কাজ</h2>
        <form method="POST" action="{{ route('admin.speakers.unpublish', $speaker) }}" data-confirm="প্রোফাইলটি প্রকাশ থেকে সরানো হবে। নিশ্চিত?">
            @csrf<button type="submit" class="btn-danger btn-sm">প্রকাশ থেকে সরান</button>
        </form>
        <p class="mt-2 text-sm"><a href="{{ route('speakers.show', $speaker->slug) }}" target="_blank" rel="noopener" class="text-emerald-800 underline">পাবলিক প্রোফাইল দেখুন</a></p>
    </div>
</div>
@endsection

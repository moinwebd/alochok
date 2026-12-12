@extends('layouts.dashboard')

@section('title', $speaker->name.' — অ্যাডমিন')
@section('page_title', 'বক্তা')
@section('dashboard_area', 'admin')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">{{ $speaker->name }}</h1>
<p class="mt-1 text-stone-600">{{ $speaker->designation ?? '' }} · {{ $speaker->institution ?? '' }} · {{ $speaker->district?->label() ?? '' }}</p>
<p class="mt-1 text-sm">অবস্থা: {{ __('ui.common.'.$speaker->status) }} · যাচাই: {{ $speaker->verified ? 'হ্যাঁ ('.$speaker->verified_at?->format('d M Y').')' : 'না' }} · পুনঃযাচাই: {{ $speaker->reverify_due_at?->format('d M Y') ?? '—' }}</p>

<div class="mt-5 grid gap-6 lg:grid-cols-2">
    <div class="rounded-lg border border-line bg-white p-5">
        <h2 class="font-semibold text-emerald-900">মালিক অ্যাকাউন্ট ও যাচাই আবেদন</h2>
        <p class="text-sm text-stone-500">বর্তমান মালিক: {{ $speaker->user?->name ?? 'কেউ নেই' }}@if($speaker->user) ({{ $speaker->user->email }})@endif</p>
        <form method="POST" action="{{ route('admin.speakers.link_owner', $speaker) }}" class="mt-3 flex gap-2">
            @csrf
            <input type="email" name="owner_email" required placeholder="বক্তা অ্যাকাউন্টের ইমেইল" class="min-w-0 flex-1 rounded-md border border-line px-3 py-2">
            <button type="submit" class="btn-primary btn-sm">মালিক যুক্ত করুন</button>
        </form>
        <p class="mt-1 text-xs text-stone-500">মালিক যুক্ত করলে অপেক্ষমাণ যাচাই আবেদন তৈরি হবে (আগে থেকে না থাকলে)।</p>
        @if($speaker->applications->isNotEmpty())
            <ul class="mt-3 space-y-1 text-sm">
                @foreach($speaker->applications->sortByDesc('id') as $application)
                    <li><a href="{{ route('admin.verification.show', $application) }}" class="text-emerald-800 underline">যাচাই আবেদন #{{ $application->id }}</a> · {{ __('ui.status.'.$application->status) }} · {{ $application->created_at->format('d M Y') }}</li>
                @endforeach
            </ul>
        @endif
    </div>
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
        <h2 class="font-semibold text-emerald-900">প্রকাশনা</h2>
        @if($speaker->status === 'published')
            <form method="POST" action="{{ route('admin.speakers.unpublish', $speaker) }}" data-confirm="প্রোফাইলটি প্রকাশ থেকে সরানো হবে। যাচাইয়ের তথ্য থাকবে। নিশ্চিত?">
                @csrf<button type="submit" class="btn-danger btn-sm">প্রকাশ থেকে সরান</button>
            </form>
            <p class="mt-2 text-sm"><a href="{{ route('speakers.show', $speaker->slug) }}" target="_blank" rel="noopener" class="text-emerald-800 underline">পাবলিক প্রোফাইল দেখুন</a></p>
        @elseif($speaker->verified)
            <p class="text-sm text-stone-600">প্রোফাইল যাচাইকৃত কিন্তু প্রকাশিত নয়।</p>
            <form method="POST" action="{{ route('admin.speakers.republish', $speaker) }}" class="mt-2">
                @csrf<button type="submit" class="btn-primary btn-sm">আবার প্রকাশ করুন</button>
            </form>
        @else
            <p class="text-sm text-stone-600">যাচাই সম্পন্ন হয়নি — প্রকাশ করা যাবে না।</p>
        @endif
    </div>
    <div class="rounded-lg border border-line bg-white p-5 lg:col-span-2">
        <h2 class="font-semibold text-emerald-900">ইতিহাস</h2>
        <div class="mt-3 grid gap-4 md:grid-cols-2 text-sm">
            <div>
                <h3 class="font-semibold">সাম্প্রতিক বুকিং</h3>
                <ul class="mt-1 space-y-1">
                    @forelse($speaker->bookings->sortByDesc('id')->take(10) as $booking)
                        <li>{{ $booking->date->format('d M Y') }} · {{ $booking->organiser->name }} · {{ __('ui.status.'.$booking->status) }}</li>
                    @empty<li class="text-stone-500">কোনো বুকিং নেই।</li>@endforelse
                </ul>
            </div>
            <div>
                <h3 class="font-semibold">রিভিউ</h3>
                <ul class="mt-1 space-y-1">
                    @forelse($speaker->reviews->sortByDesc('id')->take(10) as $review)
                        <li>{{ $review->rating }} / ৫ · {{ __('ui.status.'.$review->status) }}@if($review->body) — {{ \Illuminate\Support\Str::limit($review->body, 80) }}@endif</li>
                    @empty<li class="text-stone-500">কোনো রিভিউ নেই।</li>@endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection

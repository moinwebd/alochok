@extends('layouts.app')

@section('title', 'নিবন্ধন | আলোচক')
@section('robots', 'noindex, nofollow')
@section('content')
<div class="mx-auto max-w-md rounded-lg border border-line bg-white p-6">
    <a href="{{ route('home') }}" class="mb-4 flex justify-center" aria-label="আলোচক — হোম">
        <img src="{{ asset('images/logo.png') }}" srcset="{{ asset('images/logo.png') }} 1x, {{ asset('images/logo@2x.png') }} 2x" alt="আলোচক" class="h-12 w-auto" width="640" height="136">
    </a>
    <h1 class="text-2xl font-bold text-emerald-950">নিবন্ধন করুন</h1>
    
    <form method="POST" action="{{ route('register.store') }}" class="mt-4 space-y-3">
        @csrf
        @include('partials.honeypot')
        <div>
            <label for="name" class="text-sm font-semibold">নাম *</label>
            <input id="name" type="text" name="name" required autofocus value="{{ old('name') }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="email" class="text-sm font-semibold">ইমেইল *</label>
            <input id="email" type="email" name="email" required value="{{ old('email') }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="phone" class="text-sm font-semibold">ফোন (ঐচ্ছিক — বুকিংয়ের যোগাযোগে লাগবে)</label>
            <input id="phone" type="text" name="phone" value="{{ old('phone') }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <span class="text-sm font-semibold">আপনি কে? *</span>
            <label class="mt-1 flex items-start gap-2 rounded-md border border-line p-3 text-sm"><input type="radio" name="role" value="organiser" checked> <span>{{ __('ui.auth.role_organiser') }}</span></label>
            <label class="mt-2 flex items-start gap-2 rounded-md border border-line p-3 text-sm"><input type="radio" name="role" value="speaker"> <span>{{ __('ui.auth.role_speaker') }}</span></label>
            <p class="mt-1 text-xs text-stone-500">বক্তা অ্যাকাউন্ট খুললেই প্রোফাইল যাচাই হয় না — যাচাই হয় আবেদনের মাধ্যমে।</p>
        </div>
        <div>
            <label for="password" class="text-sm font-semibold">পাসওয়ার্ড * (কমপক্ষে ৮ অক্ষর)</label>
            <input id="password" type="password" name="password" required class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="password_confirmation" class="text-sm font-semibold">পাসওয়ার্ড আবার লিখুন *</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <button type="submit" class="btn-primary w-full py-3">নিবন্ধন করুন</button>
    </form>
    <p class="mt-3 text-sm text-stone-600">ইতিমধ্যে অ্যাকাউন্ট আছে? <a href="{{ route('login') }}" class="text-emerald-800 underline">লগইন করুন</a></p>

</div>
@endsection

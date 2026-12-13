@extends('layouts.app')

@section('title', 'লগইন | আলোচক')
@section('robots', 'noindex, nofollow')
@section('content')
<div class="mx-auto max-w-md rounded-lg border border-line bg-white p-6">
    <a href="{{ route('home') }}" class="mb-4 flex justify-center" aria-label="আলোচক — হোম">
        <img src="{{ asset('images/logo.png') }}" srcset="{{ asset('images/logo.png') }} 1x, {{ asset('images/logo@2x.png') }} 2x" alt="আলোচক" class="h-12 w-auto" width="640" height="136">
    </a>
    <h1 class="text-2xl font-bold text-emerald-950">লগইন</h1>
    
    <form method="POST" action="{{ route('login.store') }}" class="mt-4 space-y-3">
        @csrf
        <div>
            <label for="email" class="text-sm font-semibold">ইমেইল *</label>
            <input id="email" type="email" name="email" required autofocus value="{{ old('email') }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="password" class="text-sm font-semibold">পাসওয়ার্ড *</label>
            <input id="password" type="password" name="password" required class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember"> আমাকে মনে রাখুন</label>
        <button type="submit" class="btn-primary w-full py-3">লগইন</button>
    </form>
    <p class="mt-3 text-sm text-stone-600">
        <a href="{{ route('password.request') }}" class="text-emerald-800 underline">পাসওয়ার্ড ভুলে গেছেন?</a>
        · অ্যাকাউন্ট নেই? <a href="{{ route('register') }}" class="text-emerald-800 underline">নিবন্ধন করুন</a>
    </p>
    <p class="mt-2 text-xs text-stone-500">অ্যাডমিন এখানে লগইন করেন না — অ্যাডমিন পেজ আলাদা।</p>

</div>
@endsection

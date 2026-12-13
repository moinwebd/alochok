@extends('layouts.app')

@section('title', 'পাসওয়ার্ড রিসেট | আলোচক')
@section('robots', 'noindex, nofollow')
@section('content')
<div class="mx-auto max-w-md rounded-lg border border-line bg-white p-6">
    <a href="{{ route('home') }}" class="mb-4 flex justify-center" aria-label="আলোচক — হোম">
        <img src="{{ asset('images/logo.png') }}" srcset="{{ asset('images/logo.png') }} 1x, {{ asset('images/logo@2x.png') }} 2x" alt="আলোচক" class="h-12 w-auto" width="640" height="136">
    </a>
    <h1 class="text-2xl font-bold text-emerald-950">নতুন পাসওয়ার্ড দিন</h1>
    
    <form method="POST" action="{{ route('password.update') }}" class="mt-4 space-y-3">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div>
            <label for="email" class="text-sm font-semibold">ইমেইল *</label>
            <input id="email" type="email" name="email" required value="{{ old('email', $request->email) }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="password" class="text-sm font-semibold">নতুন পাসওয়ার্ড * (কমপক্ষে ৮ অক্ষর)</label>
            <input id="password" type="password" name="password" required class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <div>
            <label for="password_confirmation" class="text-sm font-semibold">পাসওয়ার্ড আবার লিখুন *</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <button type="submit" class="btn-primary w-full py-3">পাসওয়ার্ড বদলান</button>
    </form>

</div>
@endsection

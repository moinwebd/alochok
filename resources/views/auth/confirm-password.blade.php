@extends('layouts.app')

@section('title', 'পাসওয়ার্ড নিশ্চিত করুন | আলোচক')
@section('robots', 'noindex, nofollow')
@section('content')
<div class="mx-auto max-w-md rounded-lg border border-line bg-white p-6">
    <a href="{{ route('home') }}" class="mb-4 flex justify-center" aria-label="আলোচক — হোম">
        <img src="{{ asset('images/logo.png') }}" srcset="{{ asset('images/logo.png') }} 1x, {{ asset('images/logo@2x.png') }} 2x" alt="আলোচক" class="h-12 w-auto" width="640" height="136">
    </a>
    <h1 class="text-2xl font-bold text-emerald-950">পাসওয়ার্ড নিশ্চিত করুন</h1>
    <p class="mt-1 text-sm text-stone-600">নিরাপত্তার জন্য আবার পাসওয়ার্ড দিন।</p>
    <form method="POST" action="{{ route('password.confirm.store') }}" class="mt-4 space-y-3">
        @csrf
        <div>
            <label for="password" class="text-sm font-semibold">পাসওয়ার্ড *</label>
            <input id="password" type="password" name="password" required autofocus class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <button type="submit" class="btn-primary w-full py-3">নিশ্চিত করুন</button>
    </form>
</div>
@endsection

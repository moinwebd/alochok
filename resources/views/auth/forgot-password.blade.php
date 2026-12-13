@extends('layouts.app')

@section('title', 'পাসওয়ার্ড ভুলে গেছেন | আলোচক')
@section('robots', 'noindex, nofollow')
@section('content')
<div class="mx-auto max-w-md rounded-lg border border-line bg-white p-6">
    <a href="{{ route('home') }}" class="mb-4 flex justify-center" aria-label="আলোচক — হোম">
        <img src="{{ asset('images/logo.png') }}" srcset="{{ asset('images/logo.png') }} 1x, {{ asset('images/logo@2x.png') }} 2x" alt="আলোচক" class="h-12 w-auto" width="640" height="136">
    </a>
    <h1 class="text-2xl font-bold text-emerald-950">পাসওয়ার্ড ভুলে গেছেন?</h1>
    
    <p class="mt-2 text-sm text-stone-600">ইমেইল লিখুন — অ্যাকাউন্ট থাকলে রিসেট লিংক পাঠানো হবে।</p>
    <form method="POST" action="{{ route('password.email') }}" class="mt-4 space-y-3">
        @csrf
        <div>
            <label for="email" class="text-sm font-semibold">ইমেইল *</label>
            <input id="email" type="email" name="email" required autofocus value="{{ old('email') }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
        </div>
        <button type="submit" class="btn-primary w-full py-3">রিসেট লিংক পাঠান</button>
    </form>

</div>
@endsection

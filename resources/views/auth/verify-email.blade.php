@extends('layouts.app')

@section('title', 'ইমেইল যাচাই | আলোচক')
@section('robots', 'noindex, nofollow')
@section('content')
<div class="mx-auto max-w-md rounded-lg border border-line bg-white p-6">
    <a href="{{ route('home') }}" class="mb-4 flex justify-center" aria-label="আলোচক — হোম">
        <img src="{{ asset('images/logo.png') }}" srcset="{{ asset('images/logo.png') }} 1x, {{ asset('images/logo@2x.png') }} 2x" alt="আলোচক" class="h-12 w-auto" width="640" height="136">
    </a>
    <h1 class="text-2xl font-bold text-emerald-950">ইমেইল যাচাই করুন</h1>
    <p class="mt-3 text-sm leading-relaxed text-stone-600">
        আপনার ইমেইল ঠিকানায় (<strong>{{ auth()->user()->email }}</strong>) একটি যাচাই লিংক পাঠানো হয়েছে।
        ইমেইল খুলে লিংকে ক্লিক করলেই যাচাই সম্পন্ন হবে। বুকিং অনুরোধ ও যাচাই আবেদনের আগে ইমেইল যাচাই করা দরকার —
        তবে ওয়েবসাইট ঘোরা ও লগইন এখনই করা যাবে।
    </p>
    @if(session('status') === 'verification-link-sent')
        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">
            নতুন যাচাই লিংক আপনার ইমেইলে পাঠানো হয়েছে।
        </div>
    @endif
    <form method="POST" action="{{ route('verification.send') }}" class="mt-5">
        @csrf
        <button type="submit" class="btn-primary w-full py-3">আবার যাচাই লিংক পাঠান</button>
    </form>
    <p class="mt-3 text-sm text-stone-600">
        ইমেইল না পেলে স্প্যাম/জাঙ্ক ফোল্ডার দেখুন, অথবা উপরের বাটনে আবার পাঠান।
    </p>
</div>
@endsection

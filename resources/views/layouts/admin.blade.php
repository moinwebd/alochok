<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'অ্যাডমিন — আলোচক')</title>
    <meta name="robots" content="noindex, nofollow">
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-paper font-sans text-ink">
    <header class="sticky top-0 z-40 border-b border-line bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3">
            <a href="{{ route('admin.dashboard') }}" class="text-xl font-bold text-emerald-900">আলোচক <span class="text-sm font-medium text-stone-500">অ্যাডমিন</span></a>
            <nav class="hidden items-center gap-1.5 lg:flex">
                <a href="{{ route('admin.dashboard') }}" class="nav-link">ড্যাশবোর্ড</a>
                <a href="{{ route('admin.verification.index') }}" class="nav-link">যাচাইকেন্দ্র</a>
                <a href="{{ route('admin.speakers.index') }}" class="nav-link">বক্তা</a>
                <a href="{{ route('admin.prospects.index') }}" class="nav-link">প্রার্থী</a>
                <a href="{{ route('admin.bookings.index') }}" class="nav-link">বুকিং</a>
                <a href="{{ route('admin.blog.index') }}" class="nav-link">ব্লগ</a>
                <a href="{{ route('admin.premium.requests') }}" class="nav-link">প্রিমিয়াম</a>
                <a href="{{ route('admin.payments.index') }}" class="nav-link">পেমেন্ট</a>
                <a href="{{ route('admin.reviews.index') }}" class="nav-link">রিভিউ</a>
                <a href="{{ route('admin.reports.index') }}" class="nav-link">রিপোর্ট</a>
                <a href="{{ route('admin.activity.index') }}" class="nav-link">লগ</a>
            </nav>
            <form method="POST" action="{{ route('admin.logout') }}" class="inline">
                @csrf
                <button type="submit" class="btn-outline btn-sm">লগআউট</button>
            </form>
        </div>
    </header>
    <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6">
        @if(session('status'))
            <div class="mb-5 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-900" role="status">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="mb-5 rounded-md border border-red-100 bg-red-50 px-4 py-3 text-red-800" role="alert">
                <ul class="list-disc pl-5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>
</body>
</html>

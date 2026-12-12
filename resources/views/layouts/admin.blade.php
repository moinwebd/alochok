<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'অ্যাডমিন — আলোচক')</title>
    <meta name="robots" content="noindex, nofollow">
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-paper font-sans text-ink">
    <header class="sticky top-0 z-40 border-b border-line bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3">
            <a href="{{ route('admin.dashboard') }}" class="text-xl font-bold text-emerald-900">আলোচক <span class="text-sm font-medium text-stone-500">অ্যাডমিন</span></a>
            @php
                $adminLinks = [
                    ['admin.dashboard', 'ড্যাশবোর্ড'],
                    ['admin.verification.index', 'যাচাইকেন্দ্র'],
                    ['admin.speakers.index', 'বক্তা'],
                    ['admin.prospects.index', 'প্রার্থী'],
                    ['admin.bookings.index', 'বুকিং'],
                    ['admin.blog.index', 'ব্লগ'],
                    ['admin.premium.requests', 'প্রিমিয়াম'],
                    ['admin.premium.plans', 'প্রিমিয়াম প্ল্যান'],
                    ['admin.payments.index', 'পেমেন্ট'],
                    ['admin.reviews.index', 'রিভিউ'],
                    ['admin.reports.index', 'রিপোর্ট'],
                    ['admin.contact.index', 'যোগাযোগ বার্তা'],
                    ['admin.activity.index', 'লগ'],
                ];
            @endphp
            <nav class="hidden flex-wrap items-center gap-1.5 lg:flex">
                @foreach($adminLinks as [$routeName, $label])
                    <a href="{{ route($routeName) }}" class="nav-link">{{ $label }}</a>
                @endforeach
            </nav>
            <div class="flex items-center gap-2">
                <button type="button" data-nav-toggle aria-expanded="false" aria-label="মেনু" class="btn-outline btn-sm lg:hidden">মেনু</button>
                <form method="POST" action="{{ route('admin.logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="btn-outline btn-sm">লগআউট</button>
                </form>
            </div>
        </div>
        <div data-mobile-nav class="hidden border-t border-line bg-white px-4 py-3 lg:hidden">
            <nav>
                @foreach($adminLinks as [$routeName, $label])
                    <a href="{{ route($routeName) }}" class="flex min-h-11 items-center rounded-xl px-3 py-2.5 text-base font-semibold text-emerald-950/80 hover:bg-emerald-50">{{ $label }}</a>
                @endforeach
            </nav>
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

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', __('ui.seo.site_title'))</title>
    <meta name="description" content="@yield('meta_description', __('ui.seo.site_desc'))">
    @hasSection('canonical')
        <link rel="canonical" href="@yield('canonical')">
    @endif
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('og_title', trim($__env->yieldContent('title', __('ui.seo.site_title'))))">
    <meta property="og:description" content="@yield('og_description', trim($__env->yieldContent('meta_description', __('ui.seo.site_desc'))))">
    <meta property="og:site_name" content="Alochok">
    <meta name="twitter:card" content="summary">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <meta name="theme-color" content="#123d35">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="flex min-h-screen flex-col bg-paper font-sans text-ink">
    @php
        $navLinks = [
            ['route' => 'speakers.index', 'label' => __('ui.nav.speakers'), 'active' => request()->routeIs('speakers.index', 'speakers.show')],
            ['route' => 'speakers.free_on_date', 'label' => __('ui.nav.free_on_date'), 'active' => request()->routeIs('speakers.free_on_date')],
            ['route' => 'blog.index', 'label' => 'ব্লগ', 'active' => request()->routeIs('blog.index', 'blog.show')],
            ['route' => 'how_verification_works', 'label' => __('ui.nav.how_verification_works'), 'active' => request()->routeIs('how_verification_works')],
            ['route' => 'about', 'label' => __('ui.nav.about'), 'active' => request()->routeIs('about')],
        ];
        $unreadCount = auth()->check() ? auth()->user()->unreadNotifications()->count() : 0;
    @endphp
    <header class="site-header" data-site-header>
        <div class="mx-auto flex max-w-7xl flex-nowrap items-center justify-between gap-3 px-4 py-3 sm:px-6">
            <a href="{{ route('home') }}" class="flex shrink-0 items-baseline gap-2.5 whitespace-nowrap" aria-label="আলোচক — হোম">
                <span class="logo-bengali">আলোচক</span>
                <span class="logo-english hidden xl:inline">ALOCHOK</span>
            </a>
            <nav class="hidden shrink-0 items-center gap-1 xl:flex" aria-label="{{ __('ui.nav.main') }}">
                @foreach($navLinks as $link)
                    <a href="{{ route($link['route']) }}" @class(['nav-link', 'nav-link-active' => $link['active']]) @if($link['active']) aria-current="page" @endif>{{ $link['label'] }}</a>
                @endforeach
            </nav>
            <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                <form method="POST" action="{{ route('locale.switch') }}" class="hidden sm:block">
                    @csrf
                    <input type="hidden" name="locale" value="{{ app()->getLocale() === 'bn' ? 'en' : 'bn' }}">
                    <button type="submit" class="btn-outline btn-sm">{{ app()->getLocale() === 'bn' ? 'English' : 'বাংলা' }}</button>
                </form>
                @auth
                    <a href="{{ route('chat.index') }}" class="btn-outline btn-sm hidden 2xl:inline-block">চ্যাট</a>
                    <a href="{{ route('notifications.index') }}" class="btn-outline btn-sm" aria-label="{{ __('ui.nav.notifications') }}">
                        বিজ্ঞপ্তি @if($unreadCount > 0) ({{ $unreadCount }}) @endif
                    </a>
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="btn-outline btn-sm hidden sm:inline-block">{{ __('ui.nav.my_dashboard') }}</a>
                    @elseif(auth()->user()->isSpeaker() || auth()->user()->isAssistant())
                        <a href="{{ route('speaker.dashboard') }}" class="btn-outline btn-sm hidden sm:inline-block">{{ __('ui.nav.my_dashboard') }}</a>
                    @elseif(auth()->user()->isOrganiser() && auth()->user()->assistedSpeakers()->exists())
                        <a href="{{ route('speaker.dashboard') }}" class="btn-outline btn-sm hidden sm:inline-block">{{ __('ui.nav.my_dashboard') }}</a>
                    @elseif(auth()->user()->isOrganiser())
                        <a href="{{ route('organiser.dashboard') }}" class="btn-outline btn-sm hidden sm:inline-block">{{ __('ui.nav.my_dashboard') }}</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="btn-outline btn-sm">{{ __('ui.nav.logout') }}</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn-outline btn-sm">{{ __('ui.nav.login') }}</a>
                    <a href="{{ route('register') }}" class="btn-primary btn-sm">{{ __('ui.nav.register') }}</a>
                @endauth
                <button type="button" data-nav-toggle aria-expanded="false" aria-label="মেনু" class="btn-outline btn-sm xl:hidden">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                    <span class="sr-only">মেনু</span>
                </button>
            </div>
        </div>
        <div data-mobile-nav class="hidden border-t border-line bg-white px-4 py-3 sm:px-6 xl:hidden">
            <nav aria-label="{{ __('ui.nav.main') }}">
                @foreach($navLinks as $link)
                    <a href="{{ route($link['route']) }}" @class(['flex min-h-11 items-center gap-2 rounded-xl px-3 py-2.5 text-base font-semibold text-emerald-950/80 transition hover:bg-emerald-50', 'bg-emerald-100 font-bold text-emerald-950' => $link['active']]) @if($link['active']) aria-current="page" @endif>{{ $link['label'] }}</a>
                @endforeach
                @auth
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="flex min-h-11 items-center gap-2 rounded-xl px-3 py-2.5 text-base font-semibold text-emerald-950/80 transition hover:bg-emerald-50">{{ __('ui.nav.my_dashboard') }}</a>
                    @elseif(auth()->user()->isSpeaker() || auth()->user()->isAssistant())
                        <a href="{{ route('speaker.dashboard') }}" class="flex min-h-11 items-center gap-2 rounded-xl px-3 py-2.5 text-base font-semibold text-emerald-950/80 transition hover:bg-emerald-50">{{ __('ui.nav.my_dashboard') }}</a>
                    @elseif(auth()->user()->isOrganiser() && auth()->user()->assistedSpeakers()->exists())
                        <a href="{{ route('speaker.dashboard') }}" class="flex min-h-11 items-center gap-2 rounded-xl px-3 py-2.5 text-base font-semibold text-emerald-950/80 transition hover:bg-emerald-50">{{ __('ui.nav.my_dashboard') }}</a>
                    @elseif(auth()->user()->isOrganiser())
                        <a href="{{ route('organiser.dashboard') }}" class="flex min-h-11 items-center gap-2 rounded-xl px-3 py-2.5 text-base font-semibold text-emerald-950/80 transition hover:bg-emerald-50">{{ __('ui.nav.my_dashboard') }}</a>
                    @endif
                    <a href="{{ route('chat.index') }}" class="flex min-h-11 items-center gap-2 rounded-xl px-3 py-2.5 text-base font-semibold text-emerald-950/80 transition hover:bg-emerald-50">চ্যাট</a>
                    <a href="{{ route('notifications.index') }}" class="flex min-h-11 items-center gap-2 rounded-xl px-3 py-2.5 text-base font-semibold text-emerald-950/80 transition hover:bg-emerald-50">বিজ্ঞপ্তি @if($unreadCount > 0) ({{ $unreadCount }}) @endif</a>
                @endauth
                <form method="POST" action="{{ route('locale.switch') }}" class="sm:hidden">
                    @csrf
                    <input type="hidden" name="locale" value="{{ app()->getLocale() === 'bn' ? 'en' : 'bn' }}">
                    <button type="submit" class="flex min-h-11 w-full items-center gap-2 rounded-xl px-3 py-2.5 text-left text-base font-semibold text-emerald-950/80 transition hover:bg-emerald-50">{{ app()->getLocale() === 'bn' ? 'English' : 'বাংলা' }}</button>
                </form>
            </nav>
        </div>
    </header>

    <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6">
        @if(session('status'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-900" role="status">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="mb-5 rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-red-800" role="alert">
                <ul class="list-disc pl-5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 py-12 sm:grid-cols-3 sm:px-6">
            <div>
                <p class="flex items-baseline gap-2.5">
                    <span class="text-2xl font-bold text-white">আলোচক</span>
                    <span class="font-english text-xs font-bold tracking-[0.22em] text-amber-300">ALOCHOK</span>
                </p>
                <p class="mt-3 max-w-xs text-sm leading-relaxed text-emerald-100/80">{{ __('ui.footer.tagline') }}</p>
            </div>
            <div>
                <p class="footer-head">{{ __('ui.footer.explore') }}</p>
                <ul class="mt-4 space-y-2.5 text-[15px]">
                    <li><a class="footer-link" href="{{ route('speakers.index') }}">{{ __('ui.nav.speakers') }}</a></li>
                    <li><a class="footer-link" href="{{ route('speakers.free_on_date') }}">{{ __('ui.nav.free_on_date') }}</a></li>
                    <li><a class="footer-link" href="{{ route('blog.index') }}">ব্লগ</a></li>
                    <li><a class="footer-link" href="{{ route('how_verification_works') }}">{{ __('ui.nav.how_verification_works') }}</a></li>
                    <li><a class="footer-link" href="{{ route('applications.create') }}">{{ __('ui.nav.apply') }}</a></li>
                </ul>
            </div>
            <div>
                <p class="footer-head">{{ __('ui.footer.contact') }}</p>
                <ul class="mt-4 space-y-2.5 text-[15px]">
                    <li><a class="footer-link" href="{{ route('about') }}">{{ __('ui.nav.about') }}</a></li>
                    <li><a class="footer-link" href="{{ route('privacy.show') }}">{{ __('ui.nav.privacy_policy') }}</a></li>
                    <li><a class="footer-link" href="{{ route('terms.show') }}">{{ __('ui.nav.terms') }}</a></li>
                    <li><a class="footer-link" href="{{ route('contact') }}">{{ __('ui.nav.contact') }}</a></li>
                    <li class="pt-2 text-sm text-emerald-100/60">{{ __('ui.footer.coverage') }} · {{ __('ui.footer.started') }}</li>
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10 py-5 text-center text-sm text-emerald-100/60">
            আলোচক — যাচাই করা পরিচয়, সৎ শিডিউল। · <span class="font-english">Alochok</span>
        </div>
    </footer>

    {{-- Shared verified-badge explanation. One instance for the whole
         page, opened by any [data-verified-info] button beside a
         verified badge; fixed positioning so card containers can
         never clip it. Bottom sheet on mobile, centred card above. --}}
    <div id="verified-info-popover" class="verified-popover" hidden role="dialog" aria-modal="true" aria-labelledby="verified-info-title">
        <div class="verified-popover-backdrop" data-verified-close></div>
        <div class="verified-popover-card">
            <div class="flex items-start gap-3">
                <span class="verified-popover-icon" aria-hidden="true">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>
                </span>
                <h2 id="verified-info-title" class="min-w-0 flex-1 pt-1 text-lg font-bold leading-snug text-emerald-950">যাচাইকৃত বক্তা বলতে কী বোঝায়?</h2>
                <button type="button" class="verified-popover-close" data-verified-close aria-label="বন্ধ করুন">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>
            <p class="mt-3 leading-relaxed text-stone-600">এই বক্তার পরিচয় ও জমা দেওয়া প্রাসঙ্গিক তথ্য আলোচকের নির্ধারিত যাচাই প্রক্রিয়ার মাধ্যমে পর্যালোচনা করা হয়েছে।</p>
            <ul class="mt-3 space-y-2 text-[15px] leading-relaxed text-stone-700">
                <li class="flex gap-2.5"><svg class="mt-1 h-4 w-4 shrink-0 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg><span>পরিচয়সংক্রান্ত তথ্য যাচাই করা হয়েছে।</span></li>
                <li class="flex gap-2.5"><svg class="mt-1 h-4 w-4 shrink-0 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg><span>জমা দেওয়া প্রয়োজনীয় নথি পর্যালোচনা করা হয়েছে।</span></li>
                <li class="flex gap-2.5"><svg class="mt-1 h-4 w-4 shrink-0 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg><span>প্রাসঙ্গিক প্রতিষ্ঠান, রেফারেন্স বা অফিসিয়াল প্রোফাইল যাচাই করা হয়েছে।</span></li>
            </ul>
            <p class="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm leading-relaxed text-emerald-900 ring-1 ring-emerald-800/10">যাচাইকৃত ব্যাজ বক্তার পরিচয় ও যাচাই করা তথ্যের নির্দেশক। এটি বক্তার প্রতিটি বক্তব্য, মতামত, আচরণ বা সেবার মানের নিশ্চয়তা নয়।</p>
            <a href="{{ route('how_verification_works') }}" class="btn-outline btn-sm mt-4">যাচাই কীভাবে হয় — বিস্তারিত দেখুন</a>
        </div>
    </div>
</body>
</html>

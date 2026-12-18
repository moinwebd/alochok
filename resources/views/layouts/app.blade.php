<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', __('ui.seo.site_title'))</title>
    <meta name="description" content="@yield('meta_description', __('ui.seo.site_desc'))">
    @hasSection('robots')
        <meta name="robots" content="@yield('robots')">
    @endif
    {{-- Every public page gets a canonical: the page's own section
         when it declares one (query-string filters stripped there),
         otherwise the current URL. --}}
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta property="og:url" content="@yield('canonical', url()->current())">
    <meta property="og:locale" content="bn_BD">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('og_title', trim($__env->yieldContent('title', __('ui.seo.site_title'))))">
    <meta property="og:description" content="@yield('og_description', trim($__env->yieldContent('meta_description', __('ui.seo.site_desc'))))">
    <meta property="og:site_name" content="Alochok">
    <meta property="og:image" content="@yield('og_image', asset('images/og-image.jpg'))">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:type" content="image/jpeg">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('og_title', trim($__env->yieldContent('title', __('ui.seo.site_title'))))">
    <meta name="twitter:description" content="@yield('og_description', trim($__env->yieldContent('meta_description', __('ui.seo.site_desc'))))">
    <meta name="twitter:image" content="@yield('og_image', asset('images/og-image.jpg'))">
    @include('partials.brand-head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="flex min-h-screen flex-col bg-paper font-sans text-ink">
    <a href="#main-content" class="skip-link">মূল বিষয়বস্তুতে যান</a>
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
        <div class="mx-auto flex max-w-6xl flex-nowrap items-center justify-between gap-2 px-4 py-3 sm:px-6 xl:gap-3">
            <a href="{{ route('home') }}" class="flex shrink-0 items-center" aria-label="আলোচক — হোম">
                <img src="{{ asset('images/logo.png') }}" srcset="{{ asset('images/logo.png') }} 1x, {{ asset('images/logo@2x.png') }} 2x" alt="আলোচক" class="h-8 w-auto" width="640" height="136">
            </a>
            <nav class="hidden shrink-0 items-center gap-0.5 lg:flex xl:gap-1.5" aria-label="{{ __('ui.nav.main') }}">
                @foreach($navLinks as $link)
                    <a href="{{ route($link['route']) }}" @class(['nav-link', 'nav-link-active' => $link['active']]) @if($link['active']) aria-current="page" @endif>{{ $link['label'] }}</a>
                @endforeach
            </nav>
            <div class="flex shrink-0 items-center gap-1.5 xl:gap-2">
                @auth
                    <a href="{{ route('chat.index') }}" class="btn-outline btn-sm hidden sm:inline-block">চ্যাট</a>
                    <a href="{{ route('notifications.index') }}" class="btn-outline btn-sm hidden sm:inline-flex" aria-label="{{ __('ui.nav.notifications') }}">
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
                    <form method="POST" action="{{ route('logout') }}" class="hidden sm:inline">
                        @csrf
                        <button type="submit" class="btn-outline btn-sm">{{ __('ui.nav.logout') }}</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn-outline btn-sm">{{ __('ui.nav.login') }}</a>
                    <a href="{{ route('register') }}" class="btn-primary btn-sm hidden sm:inline-flex">{{ __('ui.nav.register') }}</a>
                @endauth
                <button type="button" data-nav-toggle aria-expanded="false" aria-controls="mobile-nav" aria-label="মেনু খুলুন" class="btn-outline btn-sm nav-toggle lg:hidden">
                    <svg class="nav-toggle-open h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                    <svg class="nav-toggle-close h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                    <span class="sr-only">মেনু</span>
                </button>
            </div>
        </div>
        <div id="mobile-nav" data-mobile-nav class="mobile-nav lg:hidden" aria-hidden="true">
            <nav class="mobile-nav-inner" aria-label="{{ __('ui.nav.main') }}">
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
                    <form method="POST" action="{{ route('logout') }}" class="mt-2 border-t border-line pt-2">
                        @csrf
                        <button type="submit" class="flex min-h-11 w-full items-center gap-2 rounded-xl px-3 py-2.5 text-left text-base font-semibold text-red-700 transition hover:bg-red-50">{{ __('ui.nav.logout') }}</button>
                    </form>
                @else
                    <div class="mt-2 grid grid-cols-2 gap-2 border-t border-line pt-3">
                        <a href="{{ route('login') }}" class="btn-outline">{{ __('ui.nav.login') }}</a>
                        <a href="{{ route('register') }}" class="btn-primary">{{ __('ui.nav.register') }}</a>
                    </div>
                @endauth
            </nav>
        </div>
    </header>
    <button type="button" data-mobile-nav-backdrop class="mobile-nav-backdrop lg:hidden" aria-label="মেনু বন্ধ করুন" tabindex="-1" hidden></button>

    <main id="main-content" tabindex="-1" class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6">
        @auth
            @if(! auth()->user()->isAdmin() && ! auth()->user()->hasVerifiedEmail())
                <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-amber-900" role="status">
                    আপনার ইমেইল এখনো যাচাই করা হয়নি — বুকিং অনুরোধ ও যাচাই আবেদনের আগে ইমেইল যাচাই করুন।
                    <a href="{{ route('verification.notice') }}" class="font-semibold underline">ইমেইল যাচাই করুন</a>
                </div>
            @endif
        @endauth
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
                <a href="{{ route('home') }}" class="inline-flex" aria-label="আলোচক — হোম">
                    <img src="{{ asset('images/logo-light.png') }}" srcset="{{ asset('images/logo-light.png') }} 1x, {{ asset('images/logo-light@2x.png') }} 2x" alt="আলোচক" class="h-10 w-auto" width="640" height="136" loading="lazy">
                </a>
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

    @include('partials.verified-popover')
    @include('partials.pwa-register')
</body>
</html>

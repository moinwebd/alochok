<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'ড্যাশবোর্ড | আলোচক')</title>
    <meta name="robots" content="noindex, nofollow">
    @include('partials.brand-head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="bg-paper font-sans text-ink">
<a href="#main-content" class="skip-link">মূল বিষয়বস্তুতে যান</a>
@php
    $dashboard = \App\Support\DashboardContext::fromRequest(request(), trim($__env->yieldContent('dashboard_area')) ?: null);
    $dashboardUser = $dashboard->user();
    $pageTitle = trim($__env->yieldContent('page_title')) ?: 'ড্যাশবোর্ড';
    $unreadNotifications = $dashboard->unreadNotifications();
@endphp

<div class="dashboard-shell" data-dashboard-shell data-area="{{ $dashboard->area() }}">
    <button type="button" class="dashboard-overlay" data-dashboard-overlay aria-label="মেনু বন্ধ করুন" tabindex="-1"></button>

    {{-- Primary dashboard navigation. Public website navigation
         lives in layouts/app and is untouched. --}}
    <aside id="dashboard-sidebar" class="dashboard-sidebar" data-dashboard-sidebar aria-label="ড্যাশবোর্ড মেনু">
        <div class="dashboard-sidebar-head">
            <a href="{{ $dashboard->area() === 'admin' ? route('admin.dashboard') : route('home') }}" class="dashboard-brand" aria-label="আলোচক — ড্যাশবোর্ড">
                <img src="{{ asset('images/app-icon.png') }}" alt="আলোচক" class="dashboard-brand-icon" width="192" height="192">
                <span class="dashboard-brand-name">আলোচক</span>
            </a>
            <button type="button" class="dashboard-icon-button lg:hidden" data-dashboard-close aria-label="মেনু বন্ধ করুন">
                <x-dashboard.icon name="close" class="h-5 w-5" />
            </button>
            <button type="button" class="dashboard-icon-button dashboard-collapse-button" data-dashboard-collapse
                    aria-label="সাইডবার ছোট করুন" aria-expanded="true">
                <x-dashboard.icon name="collapse" class="h-5 w-5" />
            </button>
        </div>

        <div class="dashboard-account-card">
            @if($dashboard->avatarUrl())
                <img src="{{ $dashboard->avatarUrl() }}" alt="{{ $dashboardUser->name }}" class="dashboard-avatar">
            @else
                <span class="dashboard-avatar dashboard-avatar-initial" aria-hidden="true">{{ $dashboard->initial() }}</span>
            @endif
            <span class="dashboard-account-text min-w-0">
                <span class="block truncate font-semibold text-emerald-950">{{ $dashboardUser->name }}</span>
                <span class="block truncate text-[13px] text-stone-500">{{ $dashboard->roleLabel() }}</span>
            </span>
        </div>

        <nav class="dashboard-nav" aria-label="ড্যাশবোর্ড">
            @foreach($dashboard->menu() as $section)
                <p class="dashboard-nav-heading">{{ $section['label'] }}</p>
                <ul class="space-y-1">
                    @foreach($section['items'] as $item)
                        <li><x-dashboard.nav-item :item="$item" /></li>
                    @endforeach
                </ul>
            @endforeach
        </nav>

        <div class="dashboard-sidebar-foot">
            {{-- Dual-role switcher: only when real activity exists
                 on the other side (speaker who organises, organiser
                 who assists a speaker, ...). --}}
            @foreach($dashboard->switcherLinks() as $switcher)
                <a href="{{ $switcher['href'] }}" class="dashboard-nav-item" data-area-switcher title="{{ $switcher['label'] }}">
                    <x-dashboard.icon name="users" class="h-5 w-5 shrink-0" />
                    <span class="dashboard-nav-label min-w-0 flex-1 truncate text-left">{{ $switcher['label'] }}</span>
                </a>
            @endforeach
            <form method="POST" action="{{ $dashboard->area() === 'admin' ? route('admin.logout') : route('logout') }}">
                @csrf
                <button type="submit" class="dashboard-nav-item dashboard-logout" title="লগআউট">
                    <x-dashboard.icon name="logout" class="h-5 w-5 shrink-0" />
                    <span class="dashboard-nav-label min-w-0 flex-1 truncate text-left">লগআউট</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="dashboard-main">
        <header class="dashboard-topbar">
            <button type="button" class="dashboard-icon-button lg:hidden" data-dashboard-open
                    aria-label="মেনু খুলুন" aria-expanded="false" aria-controls="dashboard-sidebar">
                <x-dashboard.icon name="menu" class="h-6 w-6" />
            </button>

            <div class="min-w-0 flex-1">
                <p class="truncate text-lg font-bold leading-tight text-emerald-950">{{ $pageTitle }}</p>
                <nav class="dashboard-breadcrumb" aria-label="ব্রেডক্রাম্ব">
                    @hasSection('breadcrumb')
                        @yield('breadcrumb')
                    @else
                        <span>{{ $dashboard->area() === 'admin' ? 'অ্যাডমিন' : 'ড্যাশবোর্ড' }}</span>
                        <span aria-hidden="true">/</span>
                        <span aria-current="page">{{ $pageTitle }}</span>
                    @endif
                </nav>
            </div>

            <a href="{{ route('notifications.index') }}" class="dashboard-icon-button relative" aria-label="বিজ্ঞপ্তি{{ $unreadNotifications ? ' — '.$unreadNotifications.'টি অপঠিত' : '' }}">
                <x-dashboard.icon name="bell" class="h-5 w-5" />
                @if($unreadNotifications > 0)
                    <span class="dashboard-topbar-badge" data-badge="notifications">{{ $unreadNotifications }}</span>
                @endif
            </a>

            <details class="dashboard-account-menu" data-dashboard-account-menu>
                <summary class="dashboard-account-button" aria-label="অ্যাকাউন্ট মেনু">
                    @if($dashboard->avatarUrl())
                        <img src="{{ $dashboard->avatarUrl() }}" alt="" class="dashboard-avatar dashboard-avatar-sm">
                    @else
                        <span class="dashboard-avatar dashboard-avatar-sm dashboard-avatar-initial" aria-hidden="true">{{ $dashboard->initial() }}</span>
                    @endif
                    <span class="hidden min-w-0 text-left sm:block">
                        <span class="block max-w-36 truncate text-sm font-semibold leading-tight text-emerald-950">{{ $dashboardUser->name }}</span>
                        <span class="block text-xs leading-tight text-stone-500">{{ $dashboard->roleLabel() }}</span>
                    </span>
                    <x-dashboard.icon name="chevron" class="h-4 w-4 shrink-0 text-stone-500" />
                </summary>
                <div class="dashboard-account-dropdown">
                    @if($dashboard->area() === 'speaker')
                        <a href="{{ route('speaker.profile.edit') }}">আমার প্রোফাইল</a>
                        <a href="{{ route('speaker.dashboard') }}">ড্যাশবোর্ড</a>
                    @elseif($dashboard->area() === 'organiser')
                        <a href="{{ route('organiser.dashboard') }}">ড্যাশবোর্ড</a>
                    @else
                        <a href="{{ route('admin.dashboard') }}">অ্যাডমিন ড্যাশবোর্ড</a>
                    @endif
                    @foreach($dashboard->switcherLinks() as $switcher)
                        <a href="{{ $switcher['href'] }}" data-area-switcher>{{ $switcher['label'] }}</a>
                    @endforeach
                    <a href="{{ route('home') }}">ওয়েবসাইট দেখুন</a>
                    <form method="POST" action="{{ $dashboard->area() === 'admin' ? route('admin.logout') : route('logout') }}">
                        @csrf
                        <button type="submit">লগআউট</button>
                    </form>
                </div>
            </details>
        </header>

        <main id="main-content" tabindex="-1" class="dashboard-content">
            @if(! $dashboardUser->isAdmin() && ! $dashboardUser->hasVerifiedEmail())
                <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-amber-900" role="status">
                    আপনার ইমেইল এখনো যাচাই করা হয়নি — বুকিং অনুরোধ ও যাচাই আবেদনের আগে ইমেইল যাচাই করুন।
                    <a href="{{ route('verification.notice') }}" class="font-semibold underline">ইমেইল যাচাই করুন</a>
                </div>
            @endif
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
    </div>
</div>
@include('partials.verified-popover')
<script>
    // Mobile drawer a11y: below lg a closed sidebar is off-canvas,
    // so it must also be inert / aria-hidden (not tabbable, not
    // announced). The main bundle toggles .is-nav-open on the
    // shell; observe that class and the breakpoint to stay in sync.
    (function () {
        var shell = document.querySelector('[data-dashboard-shell]');
        var sidebar = document.querySelector('[data-dashboard-sidebar]');
        if (!shell || !sidebar) return;
        var belowLg = window.matchMedia('(max-width: 1023.98px)');
        function syncSidebar() {
            var hidden = belowLg.matches && !shell.classList.contains('is-nav-open');
            if (hidden) {
                sidebar.setAttribute('inert', '');
                sidebar.setAttribute('aria-hidden', 'true');
            } else {
                sidebar.removeAttribute('inert');
                sidebar.removeAttribute('aria-hidden');
            }
        }
        new MutationObserver(syncSidebar).observe(shell, { attributes: true, attributeFilter: ['class'] });
        if (belowLg.addEventListener) belowLg.addEventListener('change', syncSidebar);
        window.addEventListener('resize', syncSidebar, { passive: true });
        syncSidebar();
    })();
</script>
@include('partials.pwa-register')
</body>
</html>

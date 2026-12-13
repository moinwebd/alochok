<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('ui.errors.410_title') }} | আলোচক</title>
    <meta name="robots" content="noindex, nofollow">
    @include('partials.brand-head')
    <style>
        body { margin:0; font-family:'Hind Siliguri','Noto Sans Bengali',system-ui,sans-serif; background:#faf7f0; color:#1c2420; }
        main { max-width:36rem; margin:0 auto; padding:4rem 1.25rem; text-align:center; }
        .brand { font-size:1.75rem; font-weight:700; color:#123d35; }
        .code { font-size:3.5rem; font-weight:800; color:#123d35; margin:2rem 0 0; line-height:1; }
        h1 { font-size:1.5rem; margin:.75rem 0 .5rem; }
        p { color:#57534e; line-height:1.7; }
        .actions { margin-top:2rem; display:flex; gap:.75rem; justify-content:center; flex-wrap:wrap; }
        a.btn { display:inline-block; padding:.6rem 1.25rem; border-radius:.5rem; background:#123d35; color:#fff; text-decoration:none; font-weight:600; }
        a.btn-outline { background:#fff; color:#123d35; border:1px solid #d6d3cd; }
    </style>
</head>
<body>
<main>
    <p class="brand"><img src="{{ asset('images/logo.png') }}" alt="আলোচক" style="height:3.5rem;width:auto"></p>
    <p class="code">410</p>
    <h1>{{ __('ui.errors.410_title') }}</h1>
    <p>{{ __('ui.errors.410_body') }}</p>
    <div class="actions">
        <a class="btn" href="{{ route('home') }}">হোমপেজে ফিরুন</a>
        @auth
            <a class="btn btn-outline" href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : (auth()->user()->isSpeaker() || auth()->user()->isAssistant() ? route('speaker.dashboard') : route('organiser.dashboard')) }}">আমার ড্যাশবোর্ড</a>
        @endauth
    </div>
</main>
</body>
</html>

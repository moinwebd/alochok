<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>অ্যাডমিন লগইন — আলোচক</title>
    <meta name="robots" content="noindex, nofollow">
    @include('partials.brand-head')
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-paper font-sans text-ink">
    <main class="mx-auto flex w-full max-w-md flex-1 items-center px-4 py-8">
        <div class="admin-section w-full">
            <img src="{{ asset('images/logo.png') }}" srcset="{{ asset('images/logo.png') }} 1x, {{ asset('images/logo@2x.png') }} 2x" alt="আলোচক" class="h-12 w-auto" width="640" height="136">
            <h1 class="mt-3 text-2xl font-bold text-emerald-950">অ্যাডমিন লগইন</h1>
            <p class="admin-section-note">এই পেজের ঠিকানা (ADMIN_PATH) কখনো প্রকাশ করবেন না।</p>
            @if($errors->any())
                <div class="mt-4 rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-sm text-red-800">
                    @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif
            <form method="POST" action="{{ route('admin.login.store') }}" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label for="email" class="admin-label">ইমেইল *</label>
                    <input id="email" type="email" name="email" required autofocus class="admin-input">
                </div>
                <div>
                    <label for="password" class="admin-label">পাসওয়ার্ড *</label>
                    <input id="password" type="password" name="password" required class="admin-input">
                </div>
                <button type="submit" class="btn-primary w-full py-3">লগইন</button>
            </form>
        </div>
    </main>
    @include('partials.pwa-register')
</body>
</html>

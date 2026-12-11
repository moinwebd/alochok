<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>অ্যাডমিন লগইন — আলোচক</title>
    <meta name="robots" content="noindex, nofollow">
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-paper font-sans text-ink">
    <main class="mx-auto flex w-full max-w-md flex-1 items-center px-4">
        <div class="w-full rounded-lg border border-line bg-white p-6">
            <h1 class="text-2xl font-bold text-emerald-950">অ্যাডমিন লগইন</h1>
            <p class="mt-1 text-sm text-stone-500">এই পেজের ঠিকানা (ADMIN_PATH) কখনো প্রকাশ করবেন না।</p>
            @if($errors->any())
                <div class="mt-4 rounded-md border border-red-100 bg-red-50 px-4 py-3 text-sm text-red-800">
                    @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif
            <form method="POST" action="{{ route('admin.login.store') }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label for="email" class="text-sm font-semibold">ইমেইল *</label>
                    <input id="email" type="email" name="email" required autofocus class="mt-1 w-full rounded-md border border-line px-3 py-2">
                </div>
                <div>
                    <label for="password" class="text-sm font-semibold">পাসওয়ার্ড *</label>
                    <input id="password" type="password" name="password" required class="mt-1 w-full rounded-md border border-line px-3 py-2">
                </div>
                <button type="submit" class="btn-primary w-full py-3">লগইন</button>
            </form>
        </div>
    </main>
</body>
</html>

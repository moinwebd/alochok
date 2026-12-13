<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>অফলাইন | আলোচক</title>
    <meta name="robots" content="noindex, nofollow">
    @include('partials.brand-head')
    <style>
        body { margin:0; font-family:'Hind Siliguri','Noto Sans Bengali',system-ui,sans-serif; background:#faf8f2; color:#25332f; }
        main { max-width:32rem; margin:0 auto; padding:4rem 1.25rem; text-align:center; }
        img.logo { height:4rem; width:auto; }
        h1 { font-size:1.5rem; color:#123d35; margin:2rem 0 .5rem; }
        p { color:#57534e; line-height:1.7; }
        .actions { margin-top:2rem; display:flex; gap:.75rem; justify-content:center; flex-wrap:wrap; }
        a.btn, button.btn { display:inline-block; padding:.6rem 1.25rem; border-radius:.5rem; background:#123d35; color:#fff; text-decoration:none; font-weight:600; border:0; font:inherit; cursor:pointer; }
    </style>
</head>
<body>
    <main>
        <img class="logo" src="{{ asset('images/logo.png') }}" alt="আলোচক">
        <h1>ইন্টারনেট সংযোগ নেই</h1>
        <p>আপনি এখন অফলাইনে আছেন। সংযোগ ফিরে এলে আবার চেষ্টা করুন — আগে দেখা পেজগুলো অফলাইনেও খুলতে পারে।</p>
        <div class="actions">
            <button type="button" class="btn" onclick="window.location.reload()">আবার চেষ্টা করুন</button>
            <a class="btn" href="{{ route('home') }}">হোমে যান</a>
        </div>
    </main>
</body>
</html>

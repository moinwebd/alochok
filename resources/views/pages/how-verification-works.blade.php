@extends('layouts.app')

@section('title', 'যাচাই কীভাবে হয় | আলোচক')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">যাচাই কীভাবে হয়</h1>
<p class="mt-2 max-w-2xl leading-relaxed text-stone-600">“ভেরিফায়েড” ব্যাজ মানে এই ৪টি ধাপ পার হয়েছে। কোনো ধাপে সন্দেহ থাকলে প্রোফাইল প্রকাশ হয় না।</p>
<div class="mt-6 grid gap-4 md:grid-cols-2">
    <div class="rounded-lg border border-line bg-white p-5">
        <p class="font-english text-2xl font-bold text-gold">01</p>
        <h2 class="font-semibold">আবেদন ও নথি</h2>
        <p class="mt-1 text-sm leading-relaxed text-stone-600">আবেদন ফরমের সঙ্গে এনআইডি ও সার্টিফিকেটের ছবি জমা দিতে হয়। এগুলো শুধু অ্যাডমিন দেখেন — কখনো প্রকাশ করা হয় না।</p>
    </div>
    <div class="rounded-lg border border-line bg-white p-5">
        <p class="font-english text-2xl font-bold text-gold">02</p>
        <h2 class="font-semibold">ভিডিও কলে পরিচয় মেলানো</h2>
        <p class="mt-1 text-sm leading-relaxed text-stone-600">অ্যাডমিন ভিডিও কলে সরাসরি কথা বলে পরিচয় মেলান — ছবি আর মানুষ এক কি না।</p>
    </div>
    <div class="rounded-lg border border-line bg-white p-5">
        <p class="font-english text-2xl font-bold text-gold">03</p>
        <h2 class="font-semibold">প্রতিষ্ঠান ও রেফারেন্স</h2>
        <p class="mt-1 text-sm leading-relaxed text-stone-600">ডিগ্রির প্রতিষ্ঠান বা দুজন রেফারেন্স থেকে নিশ্চিত হওয়া হয়।</p>
    </div>
    <div class="rounded-lg border border-line bg-white p-5">
        <p class="font-english text-2xl font-bold text-gold">04</p>
        <h2 class="font-semibold">অফিসিয়াল পেজ মেলানো</h2>
        <p class="mt-1 text-sm leading-relaxed text-stone-600">বক্তার অফিসিয়াল ফেসবুক/ইউটিউব পেজের সঙ্গে মেলানো হয় — দুই দিকের মিলই সবচেয়ে শক্ত প্রমাণ। বক্তার অফিসিয়াল পেজ থেকে আলোচক প্রোফাইলের লিংক দিতে অনুরোধ করা হয়।</p>
    </div>
</div>
<div class="mt-6 max-w-2xl space-y-3 rounded-lg border border-line bg-white p-5 leading-relaxed text-stone-700">
    <h2 class="font-semibold text-emerald-900">আরও নিয়ম</h2>
    <ul class="list-disc pl-5 text-sm">
        <li>বছরে একবার পুনঃযাচাই: পদবি, প্রতিষ্ঠান, যোগাযোগের মাধ্যম হালনাগাদ আছে কি না।</li>
        <li>একই নামে দ্বিতীয় আবেদন এলে অ্যাডমিন মিলিয়ে দেখেন কোনটি আসল।</li>
        <li>যা যাচাই হয়নি, তা যাচাই হয়েছে বলে দাবি করা হয় না।</li>
        <li>ভুয়া তথ্য প্রমাণিত হলে প্রোফাইল স্থায়ীভাবে বাতিল।</li>
        <li>যেকোনো দর্শক “রিপোর্ট করুন” বোতামে অভিযোগ জানাতে পারেন।</li>
    </ul>
</div>
@endsection

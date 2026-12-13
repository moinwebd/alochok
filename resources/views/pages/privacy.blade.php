@extends('layouts.app')

@section('title', 'গোপনীয়তা নীতি | আলোচক')
@section('canonical', route('privacy.show'))
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">গোপনীয়তা নীতি</h1>
<div class="mt-4 max-w-2xl space-y-4 leading-relaxed text-stone-700">
    <p>আলোচক আপনার তথ্য যেভাবে ব্যবহার করে, তা এখানে লেখা আছে।</p>
    <h2 class="text-xl font-bold text-emerald-900">আমরা যা সংগ্রহ করি</h2>
    <ul class="list-disc pl-5">
        <li>অ্যাকাউন্ট: নাম, ইমেইল, পাসওয়ার্ড (এনক্রিপ্ট করা), ফোন নম্বর (যদি দেন)।</li>
        <li>বক্তার আবেদন: পরিচয় ও সার্টিফিকেটের নথি — শুধু অ্যাডমিনের যাচাইয়ের জন্য, কখনো প্রকাশ করা হয় না।</li>
        <li>বুকিং ও চ্যাট: বুকিংয়ের বিবরণ ও বার্তা — শুধু সংশ্লিষ্ট পক্ষ ও অ্যাডমিন দেখতে পারেন।</li>
    </ul>
    <h2 class="text-xl font-bold text-emerald-900">যা কখনো প্রকাশ করা হয় না</h2>
    <p>এনআইডি, সার্টিফিকেটের ছবি, ব্যক্তিগত ফোন নম্বর ও বাসার ঠিকানা কখনো পাবলিক করা হয় না। বুকড দিনে শুধু জেলা দেখানো হয় — আয়োজকের নাম নয়।</p>
    <h2 class="text-xl font-bold text-emerald-900">তৃতীয় পক্ষ</h2>
    <p>সাইটে Google Fonts ব্যবহৃত হয়। ভবিষ্যতে Google AdSense যোগ হলে বিজ্ঞাপনের জন্য কুকি ব্যবহার হতে পারে — তখন এই নীতি হালনাগাদ করা হবে।</p>
    <h2 class="text-xl font-bold text-emerald-900">তথ্য মুছে ফেলা ও সংশোধন</h2>
    <p>আপনার তথ্য সংশোধন বা মুছে ফেলতে চাইলে যোগাযোগ পেজ থেকে জানান। যাচাইয়ের নথি মুছে ফেলার অনুরোধ এলে আইনি প্রয়োজন ছাড়া তা মুছে ফেলা হবে।</p>
    <p>যোগাযোগ: <a href="{{ route('contact') }}" class="text-emerald-800 underline">যোগাযোগ পেজ</a></p>
</div>
@endsection

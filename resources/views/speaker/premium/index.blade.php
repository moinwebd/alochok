@extends('layouts.dashboard')

@section('title', 'প্রিমিয়াম প্রোফাইল | আলোচক')
@section('page_title', 'প্রিমিয়াম ও পেমেন্ট')
@section('dashboard_area', 'speaker')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">প্রিমিয়াম প্রোফাইল</h1>
@include('speaker.partials.profile-selector')
@if($speaker->status !== 'published' || ! $speaker->verified)
    <p class="mt-3 rounded-md border border-amber-200 bg-amber-100 px-4 py-3 text-amber-900">খেয়াল করুন: ডিরেক্টরির “প্রিমিয়াম বক্তা” সেকশনে জায়গা পেতে প্রোফাইলকে একই সঙ্গে <strong>প্রকাশিত</strong>, <strong>যাচাইকৃত</strong> এবং <strong>সম্পূর্ণ</strong> (ছবি, জীবনী, বিষয় ও ফি দেওয়া) হতে হবে। এই মুহূর্তে আপনার প্রোফাইল {{ $speaker->status !== 'published' ? 'প্রকাশিত নয়' : 'প্রকাশিত' }}{{ $speaker->verified ? '' : ' এবং যাচাইকৃত নয়' }} — তাই প্রিমিয়াম থাকলেও সেকশনে দেখা যাবে না, যতক্ষণ না এই শর্তগুলো পূরণ হয়।</p>
@endif

@if($active)
    <p class="mt-3 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-900">আপনার প্রোফাইল এখন <strong>প্রিমিয়াম</strong> — {{ $active->plan->name }} · মেয়াদ {{ $active->expires_at?->format('d M Y') }} পর্যন্ত। এখন নবায়ন করলে মেয়াদ বর্তমান মেয়াদের পর থেকে বাড়বে।</p>
@elseif($expiredPremium)
    <p class="mt-3 rounded-md border border-amber-200 bg-amber-100 px-4 py-3 text-amber-900">আপনার প্রিমিয়ামের <strong>মেয়াদ শেষ হয়েছে — নবায়ন করুন</strong>@if($expiredPremium->expires_at) (মেয়াদ শেষ: {{ $expiredPremium->expires_at->format('d M Y') }})@endif। নবায়ন না করা পর্যন্ত প্রোফাইলটি সাধারণ তালিকায় থাকবে।</p>
@endif
@if(! empty($premiumBasicsMissing))
    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-100 px-4 py-3 text-amber-900" role="status">
        আপনার প্রিমিয়াম সক্রিয় আছে, কিন্তু ডিরেক্টরির “প্রিমিয়াম বক্তা” সেকশনে জায়গা পেতে প্রোফাইলে এই তথ্যগুলো বাকি:
        <strong>{{ implode(', ', $premiumBasicsMissing) }}</strong>।
        এগুলো দিলেই পুরো মেয়াদজুড়ে সেকশনে নিশ্চিত জায়গা পাবেন।
        <a href="{{ route('speaker.profile.edit') }}" class="font-semibold underline">প্রোফাইল সম্পূর্ণ করুন</a>
    </div>
@endif
@if(! $speaker->verified)
    <p class="mt-3 rounded-md border border-amber-200 bg-amber-100 px-4 py-3 text-amber-900">প্রিমিয়াম অনুরোধ করতে হলে আগে প্রোফাইল যাচাই হতে হবে।</p>
@elseif($speaker->is_sample)
    <p class="mt-3 rounded-md border border-amber-200 bg-amber-100 px-4 py-3 text-amber-900">নমুনা প্রোফাইলের জন্য প্রিমিয়াম কেনা যায় না — এটি পরীক্ষার জন্য তৈরি, আসল বক্তার প্রোফাইল নয়।</p>
@elseif($speaker->status !== 'published')
    <p class="mt-3 rounded-md border border-amber-200 bg-amber-100 px-4 py-3 text-amber-900">প্রোফাইল প্রকাশিত না হলে প্রিমিয়াম কেনা যাবে না — আগে প্রোফাইল প্রকাশ করুন, তারপর প্রিমিয়াম অনুরোধ করুন।</p>
@else
    <p class="mt-3 text-stone-600">ফ্রি যাচাইকৃত প্রোফাইল সম্পূর্ণ কার্যকর থাকে। প্রিমিয়ামে বাড়তি সুবিধা মেলে — ডিরেক্টরির উপরে “প্রিমিয়াম বক্তা” সেকশনে নিশ্চিত জায়গা (প্রোফাইলে ছবি, জীবনী, বিষয় ও ফি দেওয়া থাকলে, পুরো মেয়াদজুড়ে), বাড়তি ভিডিও-গ্যালারি, হোয়াটসঅ্যাপ বাটন (আপনি চাইলে), মাসের রিপোর্ট, আর প্রোফাইলে বিজ্ঞাপন নয়। মূল তালিকার ক্রম সবার জন্য একই নিয়মে হয় — প্রোফাইল সম্পূর্ণ ও সক্রিয় থাকলেই উপরে ওঠা যায়।</p>
    <p class="mt-2 rounded-md border border-amber-200 bg-amber-100 px-4 py-3 text-sm text-amber-900">নিচের মূল্যগুলো <strong>খসড়া মূল্য</strong> — লাইভের আগে আসল মূল্য চূড়ান্ত হবে।</p>

    @if($pending)
        <p class="mt-4 rounded-md border border-amber-200 bg-amber-100 px-4 py-3 text-amber-900" role="status">একটি প্রিমিয়াম অনুরোধ ইতিমধ্যে <strong>অপেক্ষমাণ</strong> আছে — অ্যাডমিন পেমেন্ট যাচাই করে সিদ্ধান্ত না দেওয়া পর্যন্ত নতুন অনুরোধ পাঠানো যাবে না। তাই নিচের ফর্ম এখন বন্ধ রাখা হয়েছে।</p>
    @endif
    @if($plans->isEmpty())
        <p class="mt-5 rounded-md border border-line bg-white px-4 py-6 text-center text-stone-600">এই মুহূর্তে কোনো প্রিমিয়াম প্ল্যান সক্রিয় নেই — প্ল্যান চালু হলে এখানেই দেখা যাবে। ততক্ষণ ফ্রি যাচাইকৃত প্রোফাইল সম্পূর্ণ কার্যকর থাকে।</p>
    @else
    <div class="mt-5 grid gap-4 sm:grid-cols-2">
        @foreach($plans as $plan)
            <div class="rounded-lg border border-line bg-white p-5">
                <h2 class="text-lg font-bold text-emerald-950">{{ $plan->label() }}</h2>
                <p class="mt-1 text-xl font-bold">{{ $plan->priceLabel() }}</p>
                <ul class="mt-3 space-y-1 text-sm text-stone-700">
                    @foreach($plan->benefitLabels() as $benefit)
                        <li>• {{ $benefit }}</li>
                    @endforeach
                </ul>
                @unless($pending)
                <form method="POST" action="{{ route('speaker.premium.store') }}" class="mt-4 space-y-2">
                    @csrf
                    <input type="hidden" name="premium_plan_id" value="{{ $plan->id }}">
                    <div>
                        <label class="text-sm font-semibold">পেমেন্ট মাধ্যম *</label>
                        <select name="payment_method" required class="mt-1 w-full rounded-md border border-line px-3 py-2">
                            <option value="">বেছে নিন</option>
                            <option value="bkash" @selected((string) old('premium_plan_id') === (string) $plan->id && old('payment_method') === 'bkash')>বিকাশ</option>
                            <option value="nagad" @selected((string) old('premium_plan_id') === (string) $plan->id && old('payment_method') === 'nagad')>নগদ</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-sm font-semibold">TrxID *</label>
                        <input type="text" name="trx_id" required placeholder="পেমেন্টের ট্রানজাকশন আইডি" value="{{ (string) old('premium_plan_id') === (string) $plan->id ? old('trx_id') : '' }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
                    </div>
                    @if(config('payments.bkash_number') || config('payments.nagad_number'))
                        <p class="text-sm text-stone-700">টাকা পাঠান:
                            @if(config('payments.bkash_number')) বিকাশ <strong>{{ config('payments.bkash_number') }}</strong>@endif
                            @if(config('payments.nagad_number')) · নগদ <strong>{{ config('payments.nagad_number') }}</strong>@endif
                        </p>
                    @else
                        <p class="rounded-md border border-amber-200 bg-amber-100 px-3 py-2 text-sm text-amber-900">প্রাপকের বিকাশ/নগদ নম্বর এখনো প্রকাশ করা হয়নি — টাকা পাঠানোর আগে অ্যাডমিনের সঙ্গে যোগাযোগ করে নম্বর নিশ্চিত করুন।</p>
                    @endif
                    <button type="submit" class="btn-primary w-full">অনুরোধ পাঠান</button>
                    <p class="text-xs text-stone-500">অ্যাডমিন TrxID হাতে যাচাই করে অনুমোদন করবেন — অনুরোধ মানেই প্রিমিয়াম নয়।</p>
                </form>
                @endunless
            </div>
        @endforeach
    </div>
    @endif
@endif

<section class="mt-8">
    <h2 class="text-xl font-bold text-emerald-950">আমার অনুরোধ</h2>
    <ul class="mt-3 space-y-2 text-sm">
        @forelse($requests as $req)
            <li class="min-w-0 break-words rounded-lg border border-line bg-white p-4">
                {{ $req->plan->name }} · ৳{{ number_format($req->price_bdt ?? $req->plan->price_bdt) }} · {{ $req->duration_days ?? $req->plan->duration_days }} দিন · {{ $req->paymentMethodLabel() }} · TrxID: <span class="break-all">{{ $req->trx_id }}</span> · অবস্থা: <strong>{{ ($req->status === 'approved' && $req->expires_at && $req->expires_at->isPast()) ? 'মেয়াদ শেষ' : __('ui.status.'.$req->status) }}</strong>
                @if($req->expires_at) · মেয়াদ: {{ $req->expires_at->format('d M Y') }} পর্যন্ত @endif
                @if($req->admin_notes)<br>অ্যাডমিনের মন্তব্য: {{ $req->admin_notes }}@endif
            </li>
        @empty
            <li class="text-stone-500">কোনো অনুরোধ নেই।</li>
        @endforelse
    </ul>
    @include('partials.pagination-bn', ['paginator' => $requests])
    <p class="mt-4"><a href="{{ route('speaker.premium.report') }}" class="text-emerald-800 underline">মাসের ভিজিট ও বুকিং রিপোর্ট দেখুন</a></p>
</section>
@endsection

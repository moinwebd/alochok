@extends('layouts.dashboard')

@section('title', 'প্রিমিয়াম প্ল্যান — অ্যাডমিন')
@section('page_title', 'প্রিমিয়াম প্ল্যান')
@section('dashboard_area', 'admin')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">প্রিমিয়াম প্ল্যান</h1>
<p class="mt-2 rounded-md border border-amber-200 bg-amber-100 px-4 py-3 text-sm text-amber-900">
    এই মূল্যগুলো <strong>খসড়া</strong> — পরিকল্পনায় ৳৫০০–১,০০০/মাস প্রস্তাব করা হয়েছে। Moin লাইভের আগে আসল মূল্য চূড়ান্ত করবেন; ততক্ষণ "খসড়া মূল্য" লেবেলটি সরাবেন না।
</p>

<div class="mt-5 space-y-4">
    @foreach($plans as $plan)
        <form method="POST" action="{{ route('admin.premium.plans.update', $plan) }}" class="rounded-lg border border-line bg-white p-5">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label class="text-sm font-semibold">নাম *</label>
                    <input type="text" name="name" required value="{{ $plan->name }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
                </div>
                <div>
                    <label class="text-sm font-semibold">মূল্য (৳) *</label>
                    <input type="number" name="price_bdt" required min="0" value="{{ $plan->price_bdt }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
                </div>
                <div>
                    <label class="text-sm font-semibold">মেয়াদ (দিন) *</label>
                    <input type="number" name="duration_days" required min="1" max="365" value="{{ $plan->duration_days }}" class="mt-1 w-full rounded-md border border-line px-3 py-2">
                </div>
                <div class="flex items-end gap-4 pb-2 text-sm">
                    <label class="flex items-center gap-1"><input type="checkbox" name="is_active" value="1" @checked($plan->is_active)> সক্রিয়</label>
                    <label class="flex items-center gap-1"><input type="checkbox" name="is_draft" value="1" @checked($plan->is_draft)> খসড়া মূল্য</label>
                </div>
            </div>
            <p class="mt-2 text-sm text-stone-600">বর্তমান মূল্য: {{ $plan->priceLabel() }} · অনুরোধ: {{ $plan->requests_count }}টি</p>
            <button type="submit" class="btn-primary btn-sm mt-3">সংরক্ষণ করুন</button>
        </form>
    @endforeach
</div>
@endsection

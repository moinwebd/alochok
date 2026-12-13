@extends('layouts.dashboard')

@section('title', 'প্রিমিয়াম প্ল্যান — অ্যাডমিন')
@section('page_title', 'প্রিমিয়াম প্ল্যান')
@section('dashboard_area', 'admin')
@section('content')
<x-admin.page-header title="প্রিমিয়াম প্ল্যান" />
<p class="mt-5 rounded-xl border border-amber-200 bg-amber-100 px-4 py-3 text-sm leading-relaxed text-amber-900">
    এই মূল্যগুলো <strong>খসড়া</strong> — পরিকল্পনায় ৳৫০০–১,০০০/মাস প্রস্তাব করা হয়েছে। Moin লাইভের আগে আসল মূল্য চূড়ান্ত করবেন; ততক্ষণ "খসড়া মূল্য" লেবেলটি সরাবেন না।
</p>

<div class="mt-6 space-y-6">
    @foreach($plans as $plan)
        <div class="admin-section">
            <form method="POST" action="{{ route('admin.premium.plans.update', $plan) }}">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="admin-label">নাম *</label>
                        <input type="text" name="name" required value="{{ $plan->name }}" class="admin-input">
                    </div>
                    <div>
                        <label class="admin-label">English name</label>
                        <input type="text" name="name_en" value="{{ $plan->name_en }}" class="admin-input">
                    </div>
                    <div>
                        <label class="admin-label">মূল্য (৳) *</label>
                        <input type="number" name="price_bdt" required min="0" value="{{ $plan->price_bdt }}" class="admin-input">
                    </div>
                    <div>
                        <label class="admin-label">মেয়াদ (দিন) *</label>
                        <input type="number" name="duration_days" required min="1" max="365" value="{{ $plan->duration_days }}" class="admin-input">
                    </div>
                    <div class="flex flex-wrap items-end gap-x-5 gap-y-2 pb-2 text-sm">
                        <label class="flex min-h-11 items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked($plan->is_active) class="h-4 w-4 accent-emerald-800"> সক্রিয়</label>
                        <label class="flex min-h-11 items-center gap-2"><input type="checkbox" name="is_draft" value="1" @checked($plan->is_draft) class="h-4 w-4 accent-emerald-800"> খসড়া মূল্য</label>
                    </div>
                </div>
                <p class="admin-meta mt-3">বর্তমান মূল্য: {{ $plan->priceLabel() }} · অনুরোধ: {{ $plan->requests_count }}টি</p>
                <div class="mt-4">
                    <button type="submit" class="btn-primary btn-sm">সংরক্ষণ করুন</button>
                </div>
            </form>
            <form method="POST" action="{{ route('admin.premium.plans.destroy', $plan) }}" class="mt-4 border-t border-stone-100 pt-4" data-confirm="{{ $plan->requests_count ? 'এই প্ল্যানে অনুরোধ আছে — মোছা যাবে না, নিষ্ক্রিয় করা হবে। নিশ্চিত?' : 'প্ল্যানটি মুছে ফেলা হবে। নিশ্চিত?' }}">
                @csrf<button type="submit" class="btn-outline-danger btn-sm">{{ $plan->requests_count ? 'নিষ্ক্রিয় করুন (অনুরোধ আছে বলে মোছা যাবে না)' : 'প্ল্যান মুছুন' }}</button>
            </form>
        </div>
    @endforeach
</div>

<form method="POST" action="{{ route('admin.premium.plans.store') }}" class="admin-section mt-6">
    @csrf
    <h2 class="admin-panel-title">নতুন প্ল্যান</h2>
    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <label class="admin-label">নাম *</label>
            <input type="text" name="name" required class="admin-input">
        </div>
        <div>
            <label class="admin-label">English name</label>
            <input type="text" name="name_en" class="admin-input">
        </div>
        <div>
            <label class="admin-label">মূল্য (৳) *</label>
            <input type="number" name="price_bdt" required min="0" class="admin-input">
        </div>
        <div>
            <label class="admin-label">মেয়াদ (দিন) *</label>
            <input type="number" name="duration_days" required min="1" max="365" value="30" class="admin-input">
        </div>
        <div class="flex flex-wrap items-end gap-x-5 gap-y-2 pb-2 text-sm">
            <label class="flex min-h-11 items-center gap-2"><input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 accent-emerald-800"> সক্রিয়</label>
            <label class="flex min-h-11 items-center gap-2"><input type="checkbox" name="is_draft" value="1" checked class="h-4 w-4 accent-emerald-800"> খসড়া মূল্য</label>
        </div>
    </div>
    <div class="mt-4">
        <button type="submit" class="btn-primary btn-sm">প্ল্যান তৈরি করুন</button>
    </div>
</form>
@endsection

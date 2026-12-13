@extends('layouts.dashboard')

@section('title', 'পেমেন্ট রেকর্ড — অ্যাডমিন')
@section('page_title', 'পেমেন্ট')
@section('dashboard_area', 'admin')
@section('content')
<x-admin.page-header title="অগ্রিম পেমেন্টের রেকর্ড" subtitle="এগুলো শুধু ম্যানুয়াল রেকর্ড — কোনো লাইভ গেটওয়ে নেই, কোনো টাকা এই সাইট দিয়ে যায় না। অনুমোদনের আগে TrxID হাতে যাচাই করুন। কমিশন (খসড়া ৫–১০%) শুধু রেকর্ডের জন্য।" />

<form method="GET" action="{{ route('admin.payments.index') }}" class="admin-filter-bar mt-6">
    <select name="status" class="admin-input mt-0 w-full sm:w-72">
        <option value="">সব অবস্থা (অপেক্ষমাণ আগে)</option>
        <option value="pending" @selected(($status ?? null) === 'pending')>{{ __('ui.status.pending') }}</option><option value="approved" @selected(($status ?? null) === 'approved')>{{ __('ui.status.approved') }}</option><option value="rejected" @selected(($status ?? null) === 'rejected')>{{ __('ui.status.rejected') }}</option><option value="refunded" @selected(($status ?? null) === 'refunded')>{{ __('ui.status.refunded') }}</option>
    </select>
    <button type="submit" class="btn-outline btn-sm">ছাঁকুন</button>
</form>

<div class="mt-5 space-y-3">
    @forelse($payments as $payment)
        <div class="admin-card-row">
            <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                <p class="min-w-0 leading-relaxed"><strong class="text-emerald-950">{{ $payment->booking->speaker->name }}</strong> · {{ $payment->booking->date->format('d M Y') }} · আয়োজক: {{ $payment->booking->organiser->name }}</p>
                <p class="flex shrink-0 items-center gap-2"><span class="admin-meta">অবস্থা:</span> <x-admin.status-badge :status="$payment->status" /></p>
            </div>
            <p class="admin-meta mt-2">পরিমাণ: ৳{{ number_format($payment->amount_bdt) }} · {{ $payment->paymentMethodLabel() ?? '—' }} · TrxID: {{ $payment->trx_id ?? '—' }} · জমা দিয়েছেন: {{ $payment->recordedBy->name }}</p>
            @if($payment->commission_percent !== null)
                <p class="admin-meta mt-1">কমিশন (খসড়া): {{ $payment->commission_percent }}% — ৳{{ number_format($payment->commission_amount_bdt ?? 0) }}</p>
            @endif
            @if($payment->admin_notes)<p class="admin-meta mt-1">অ্যাডমিনের মন্তব্য: {{ $payment->admin_notes }}</p>@endif
            @if($payment->status === 'refunded')
                <p class="admin-meta mt-1">ফেরত: ৳{{ number_format($payment->refund_amount_bdt ?? $payment->amount_bdt) }}@if($payment->refund_method) · {{ $payment->refund_method === 'bkash' ? 'বিকাশ' : 'নগদ' }}@endif @if($payment->refund_trx_id) · ফেরতের TrxID: {{ $payment->refund_trx_id }}@endif @if($payment->refunded_at) · {{ $payment->refunded_at->format('d M Y') }}@endif</p>
            @endif
            @if($payment->status === 'approved' && $payment->booking->status === 'cancelled')
                <p class="mt-3 rounded-xl border border-amber-200 bg-amber-100 px-3 py-2 font-semibold text-amber-900">বুকিং বাতিল হয়েছে — অগ্রিম ফেরতের সিদ্ধান্ত বাকি।</p>
            @endif
            @if($payment->status === 'pending')
                <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-stone-100 pt-4">
                    <form method="POST" action="{{ route('admin.payments.approve', $payment) }}" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <label class="flex items-center gap-2 text-sm font-semibold text-emerald-950">কমিশন % (খসড়া)
                            <input type="number" step="0.01" min="0" max="10" name="commission_percent" value="{{ $payment->booking->commission_percent }}" class="admin-input mt-0 w-24">
                        </label>
                        <button type="submit" class="btn-primary btn-sm">অনুমোদন করুন</button>
                    </form>
                    <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" class="flex min-w-0 flex-1 flex-wrap gap-2 sm:flex-none">
                        @csrf
                        <input type="text" name="admin_notes" placeholder="বাতিলের কারণ/মন্তব্য" class="admin-input mt-0 min-w-0 flex-1 sm:w-56 sm:flex-none">
                        <button type="submit" class="btn-outline-danger btn-sm">বাতিল</button>
                    </form>
                </div>
            @elseif($payment->status === 'approved')
                <form method="POST" action="{{ route('admin.payments.refund', $payment) }}" class="mt-4 flex flex-wrap gap-2 border-t border-stone-100 pt-4">
                    @csrf
                    <input type="number" name="refund_amount_bdt" min="1" max="{{ $payment->amount_bdt }}" placeholder="ফেরতের পরিমাণ (খালি = পুরোটা)" class="admin-input mt-0 w-44">
                    <select name="refund_method" class="admin-input mt-0 w-28">
                        <option value="">মাধ্যম</option>
                        <option value="bkash">বিকাশ</option>
                        <option value="nagad">নগদ</option>
                    </select>
                    <input type="text" name="refund_trx_id" placeholder="ফেরতের TrxID" class="admin-input mt-0 w-40">
                    <input type="text" name="admin_notes" placeholder="ফেরতের কারণ" class="admin-input mt-0 min-w-0 flex-1 sm:w-56 sm:flex-none">
                    <button type="submit" class="btn-outline btn-sm">ফেরত দেওয়া হয়েছে</button>
                </form>
            @endif
        </div>
    @empty
        <p class="admin-empty-state">কোনো পেমেন্ট রেকর্ড নেই।</p>
    @endforelse
</div>
<div class="mt-5">{{ $payments->links() }}</div>
@endsection

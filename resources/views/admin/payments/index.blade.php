@extends('layouts.dashboard')

@section('title', 'পেমেন্ট রেকর্ড — অ্যাডমিন')
@section('page_title', 'পেমেন্ট')
@section('dashboard_area', 'admin')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">অগ্রিম পেমেন্টের রেকর্ড</h1>
<p class="mt-1 text-sm text-stone-600">এগুলো শুধু ম্যানুয়াল রেকর্ড — কোনো লাইভ গেটওয়ে নেই, কোনো টাকা এই সাইট দিয়ে যায় না। অনুমোদনের আগে TrxID হাতে যাচাই করুন। কমিশন (খসড়া ৫–১০%) শুধু রেকর্ডের জন্য।</p>

<form method="GET" action="{{ route('admin.payments.index') }}" class="mt-4 flex flex-wrap gap-2">
    <select name="status" class="rounded-md border border-line px-3 py-2">
        <option value="">সব অবস্থা (অপেক্ষমাণ আগে)</option>
        <option value="pending" @selected(($status ?? null) === 'pending')>{{ __('ui.status.pending') }}</option><option value="approved" @selected(($status ?? null) === 'approved')>{{ __('ui.status.approved') }}</option><option value="rejected" @selected(($status ?? null) === 'rejected')>{{ __('ui.status.rejected') }}</option><option value="refunded" @selected(($status ?? null) === 'refunded')>{{ __('ui.status.refunded') }}</option>
    </select>
    <button type="submit" class="btn-outline btn-sm">ছাঁকুন</button>
</form>
<div class="mt-5 space-y-3">
    @forelse($payments as $payment)
        <div class="rounded-lg border border-line bg-white p-5 text-sm">
            <div class="flex flex-wrap justify-between gap-2">
                <p><strong>{{ $payment->booking->speaker->name }}</strong> · {{ $payment->booking->date->format('d M Y') }} · আয়োজক: {{ $payment->booking->organiser->name }}</p>
                <p>অবস্থা: <strong>{{ __('ui.status.'.$payment->status) }}</strong></p>
            </div>
            <p class="mt-1 text-stone-600">পরিমাণ: ৳{{ number_format($payment->amount_bdt) }} · {{ $payment->paymentMethodLabel() ?? '—' }} · TrxID: {{ $payment->trx_id ?? '—' }} · জমা দিয়েছেন: {{ $payment->recordedBy->name }}</p>
            @if($payment->commission_percent !== null)
                <p class="mt-1 text-stone-600">কমিশন (খসড়া): {{ $payment->commission_percent }}% — ৳{{ number_format($payment->commission_amount_bdt ?? 0) }}</p>
            @endif
            @if($payment->admin_notes)<p class="mt-1 text-stone-600">অ্যাডমিনের মন্তব্য: {{ $payment->admin_notes }}</p>@endif
            @if($payment->status === 'approved' && $payment->booking->status === 'cancelled')
                <p class="mt-2 rounded-md border border-amber-200 bg-amber-100 px-3 py-2 font-semibold text-amber-900">বুকিং বাতিল হয়েছে — অগ্রিম ফেরতের সিদ্ধান্ত বাকি।</p>
            @endif
            @if($payment->status === 'pending')
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('admin.payments.approve', $payment) }}" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <label class="text-xs">কমিশন % (খসড়া)
                            <input type="number" step="0.01" min="0" max="100" name="commission_percent" value="{{ $payment->booking->commission_percent }}" class="w-20 rounded-md border border-line px-2 py-1">
                        </label>
                        <button type="submit" class="btn-primary btn-sm">অনুমোদন করুন</button>
                    </form>
                    <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" class="flex gap-2">
                        @csrf
                        <input type="text" name="admin_notes" placeholder="বাতিলের কারণ/মন্তব্য" class="rounded-md border border-line px-3 py-1">
                        <button type="submit" class="btn-outline-danger btn-sm">বাতিল</button>
                    </form>
                </div>
            @elseif($payment->status === 'approved')
                <form method="POST" action="{{ route('admin.payments.refund', $payment) }}" class="mt-3 flex gap-2">
                    @csrf
                    <input type="text" name="admin_notes" placeholder="ফেরতের কারণ" class="rounded-md border border-line px-3 py-1">
                    <button type="submit" class="btn-outline btn-sm">ফেরত দেওয়া হয়েছে</button>
                </form>
            @endif
        </div>
    @empty
        <p class="text-stone-600">কোনো পেমেন্ট রেকর্ড নেই।</p>
    @endforelse
</div>
<div class="mt-5">{{ $payments->links() }}</div>
@endsection

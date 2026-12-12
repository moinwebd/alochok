@extends('layouts.dashboard')

@section('title', 'প্রিমিয়াম অনুরোধ — অ্যাডমিন')
@section('page_title', 'প্রিমিয়াম')
@section('dashboard_area', 'admin')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">প্রিমিয়াম অনুরোধ</h1>
<p class="mt-1 text-sm text-stone-600">অনুমোদনের আগে বিকাশ/নগদ TrxID হাতে যাচাই করুন — অনুরোধ মানেই প্রিমিয়াম নয়। <a href="{{ route('admin.premium.plans') }}" class="font-semibold text-emerald-800 underline">প্রিমিয়াম প্ল্যান ও খসড়া মূল্য দেখুন</a></p>

<form method="GET" action="{{ route('admin.premium.requests') }}" class="mt-4 flex flex-wrap gap-2">
    <select name="status" class="rounded-md border border-line px-3 py-2">
        <option value="">সব অবস্থা (অপেক্ষমাণ আগে)</option>
        <option value="pending" @selected(($status ?? null) === 'pending')>{{ __('ui.status.pending') }}</option><option value="approved" @selected(($status ?? null) === 'approved')>{{ __('ui.status.approved') }}</option><option value="rejected" @selected(($status ?? null) === 'rejected')>{{ __('ui.status.rejected') }}</option><option value="expired" @selected(($status ?? null) === 'expired')>মেয়াদ শেষ (অনুমোদিত)</option>
    </select>
    <button type="submit" class="btn-outline btn-sm">ছাঁকুন</button>
</form>
<div class="mt-5 space-y-3">
    @forelse($requests as $req)
        <div class="rounded-lg border border-line bg-white p-5 text-sm">
            <div class="flex flex-wrap justify-between gap-2">
                <p><strong>{{ $req->speaker->name }}</strong> · {{ $req->plan->name }} · অনুরোধের সময়ের মূল্য: ৳{{ number_format($req->price_bdt ?? $req->plan->price_bdt) }} · মেয়াদ: {{ $req->duration_days ?? $req->plan->duration_days }} দিন</p>
                <p>অবস্থা: <strong>{{ __('ui.status.'.$req->status) }}</strong></p>
            </div>
            <p class="mt-1 text-stone-600">পেমেন্ট: {{ $req->paymentMethodLabel() ?? '—' }} · TrxID: {{ $req->trx_id ?? '—' }} · অনুরোধ: {{ $req->created_at->format('d M Y') }}</p>
            @if($req->starts_at)<p class="mt-1 text-stone-600">মেয়াদ: {{ $req->starts_at->format('d M Y') }} — {{ $req->expires_at?->format('d M Y') }}</p>@endif
            @if($req->admin_notes)<p class="mt-1 text-stone-600">অ্যাডমিনের মন্তব্য: {{ $req->admin_notes }}</p>@endif
            @if($req->status === 'pending')
                <div class="mt-3 flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('admin.premium.approve', $req) }}">@csrf<button type="submit" class="btn-primary btn-sm">যাচাই করে অনুমোদন করুন</button></form>
                    <form method="POST" action="{{ route('admin.premium.reject', $req) }}" class="flex gap-2">
                        @csrf
                        <input type="text" name="admin_notes" placeholder="বাতিলের কারণ" class="rounded-md border border-line px-3 py-1">
                        <button type="submit" class="btn-outline-danger btn-sm">বাতিল</button>
                    </form>
                </div>
            @endif
        </div>
    @empty
        <p class="text-stone-600">কোনো প্রিমিয়াম অনুরোধ নেই।</p>
    @endforelse
</div>
<div class="mt-5">{{ $requests->links() }}</div>
@endsection

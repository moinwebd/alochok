@extends('layouts.dashboard')

@section('title', 'প্রিমিয়াম অনুরোধ — অ্যাডমিন')
@section('page_title', 'প্রিমিয়াম')
@section('dashboard_area', 'admin')
@section('content')
<x-admin.page-header title="প্রিমিয়াম অনুরোধ" subtitle="অনুমোদনের আগে বিকাশ/নগদ TrxID হাতে যাচাই করুন — অনুরোধ মানেই প্রিমিয়াম নয়।">
    <x-slot:actions>
        <a href="{{ route('admin.premium.plans') }}" class="btn-outline">প্রিমিয়াম প্ল্যান ও খসড়া মূল্য দেখুন</a>
    </x-slot:actions>
</x-admin.page-header>

<form method="GET" action="{{ route('admin.premium.requests') }}" class="admin-filter-bar mt-6">
    <select name="status" class="admin-input mt-0 w-full sm:w-72">
        <option value="">সব অবস্থা (অপেক্ষমাণ আগে)</option>
        <option value="pending" @selected(($status ?? null) === 'pending')>{{ __('ui.status.pending') }}</option><option value="approved" @selected(($status ?? null) === 'approved')>{{ __('ui.status.approved') }}</option><option value="rejected" @selected(($status ?? null) === 'rejected')>{{ __('ui.status.rejected') }}</option><option value="expired" @selected(($status ?? null) === 'expired')>মেয়াদ শেষ (অনুমোদিত)</option>
    </select>
    <button type="submit" class="btn-outline btn-sm">ছাঁকুন</button>
</form>

<div class="mt-5 space-y-3">
    @forelse($requests as $req)
        <div class="admin-card-row">
            <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                <p class="min-w-0 leading-relaxed"><strong class="text-emerald-950">{{ $req->speaker->name }}</strong> · {{ $req->plan->name }} · অনুরোধের সময়ের মূল্য: ৳{{ number_format($req->price_bdt ?? $req->plan->price_bdt) }} · মেয়াদ: {{ $req->duration_days ?? $req->plan->duration_days }} দিন</p>
                <p class="flex shrink-0 items-center gap-2"><span class="admin-meta">অবস্থা:</span> <x-admin.status-badge :status="$req->status" /></p>
            </div>
            <p class="admin-meta mt-2">পেমেন্ট: {{ $req->paymentMethodLabel() ?? '—' }} · TrxID: {{ $req->trx_id ?? '—' }} · অনুরোধ: {{ $req->created_at->format('d M Y') }}</p>
            @if($req->starts_at)<p class="admin-meta mt-1">মেয়াদ: {{ $req->starts_at->format('d M Y') }} — {{ $req->expires_at?->format('d M Y') }}</p>@endif
            @if($req->admin_notes)<p class="admin-meta mt-1">অ্যাডমিনের মন্তব্য: {{ $req->admin_notes }}</p>@endif
            @if($req->status === 'pending')
                @php($eligibilityMissing = \App\Support\DirectoryRanking::premiumEligibilityMissing($req->speaker))
                @if($eligibilityMissing)
                    <p class="mt-3 rounded-xl border border-amber-200 bg-amber-100 px-3 py-2 font-semibold text-amber-900">সতর্কতা: প্রোফাইলের এই শর্তগুলো এখন পূরণ হচ্ছে না — {{ implode(', ', $eligibilityMissing) }}। ঠিক না হলে অনুমোদন আটকে থাকবে।</p>
                @endif
                <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-stone-100 pt-4">
                    <form method="POST" action="{{ route('admin.premium.approve', $req) }}">@csrf<button type="submit" class="btn-primary btn-sm">যাচাই করে অনুমোদন করুন</button></form>
                    <form method="POST" action="{{ route('admin.premium.reject', $req) }}" class="flex min-w-0 flex-1 flex-wrap gap-2 sm:flex-none">
                        @csrf
                        <input type="text" name="admin_notes" placeholder="বাতিলের কারণ" class="admin-input mt-0 min-w-0 flex-1 sm:w-56 sm:flex-none">
                        <button type="submit" class="btn-outline-danger btn-sm">বাতিল</button>
                    </form>
                </div>
            @endif
        </div>
    @empty
        <p class="admin-empty-state">কোনো প্রিমিয়াম অনুরোধ নেই।</p>
    @endforelse
</div>
<div class="mt-5">{{ $requests->links() }}</div>
@endsection

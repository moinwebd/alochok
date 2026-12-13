@extends('layouts.dashboard')

@section('title', 'বুকিং — অ্যাডমিন')
@section('page_title', 'বুকিং')
@section('dashboard_area', 'admin')
@section('content')
<x-admin.page-header title="বুকিং" subtitle="সব বুকিং দেখুন, অবস্থা অনুযায়ী ছাঁকুন এবং অনুরোধ নিশ্চিত, সম্পন্ন বা বাতিল করুন।" />

<form method="GET" action="{{ route('admin.bookings.index') }}" class="admin-filter-bar mt-6">
    <div class="w-full sm:w-72">
        <label class="admin-label">অবস্থা
            <select name="status" class="admin-input">
                <option value="">সব অবস্থা (অপেক্ষমাণ আগে)</option>
                <option value="requested" @selected(($status ?? null) === 'requested')>{{ __('ui.status.requested') }}</option>
                <option value="confirmed" @selected(($status ?? null) === 'confirmed')>{{ __('ui.status.confirmed') }}</option>
                <option value="completed" @selected(($status ?? null) === 'completed')>{{ __('ui.status.completed') }}</option>
                <option value="cancelled" @selected(($status ?? null) === 'cancelled')>{{ __('ui.status.cancelled') }}</option>
                <option value="expired" @selected(($status ?? null) === 'expired')>{{ __('ui.status.expired') }}</option>
            </select>
        </label>
    </div>
    <button type="submit" class="btn-outline btn-sm">ছাঁকুন</button>
</form>

<div class="admin-table-wrap mt-5">
    <table class="admin-table">
        <thead>
            <tr><th>বক্তা</th><th>তারিখ</th><th>জেলা</th><th>আয়োজক</th><th>অবস্থা</th><th>কাজ</th></tr>
        </thead>
        <tbody>
            @forelse($bookings as $booking)
                <tr>
                    <td class="font-semibold"><a href="{{ route('bookings.show', $booking) }}" class="text-emerald-800 underline">{{ $booking->speaker->name }}</a></td>
                    <td class="whitespace-nowrap">{{ $booking->date->format('d M Y') }}</td>
                    <td>{{ $booking->district ?? '—' }}</td>
                    <td>{{ $booking->organiser->name }}</td>
                    <td>
                        <x-admin.status-badge :status="$booking->status" />
                        @if($booking->status === 'requested' && $booking->hold_expires_at)
                            <span class="admin-meta mt-1 block">ধরে-রাখা শেষ: {{ $booking->hold_expires_at->format('d M Y H:i') }}</span>
                        @endif
                    </td>
                    <td>
                        <span class="flex flex-wrap items-center gap-2">
                            @if($booking->status === 'requested')
                                <form method="POST" action="{{ route('admin.bookings.confirm', $booking) }}">@csrf<button class="btn-primary btn-sm">নিশ্চিত</button></form>
                            @endif
                            @if($booking->status === 'confirmed' && ! $booking->date->isFuture())
                                <form method="POST" action="{{ route('admin.bookings.complete', $booking) }}">@csrf<button class="btn-outline btn-sm">সম্পন্ন</button></form>
                            @endif
                            <form method="POST" action="{{ route('admin.bookings.commission', $booking) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                <label class="flex items-center gap-1 text-xs font-semibold">কমিশন % (খসড়া হার)
                                    <input type="number" step="0.01" min="0" max="10" name="commission_percent" value="{{ $booking->commission_percent }}" class="admin-input mt-0 w-20">
                                </label>
                                <button class="btn-outline btn-sm">সংরক্ষণ</button>
                            </form>
                            @if(in_array($booking->status, ['requested', 'confirmed']))
                                <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}" class="flex flex-wrap items-center gap-2">@csrf<input type="text" name="reason" required aria-label="বাতিলের কারণ" placeholder="কারণ *" class="admin-input mt-0 w-36"><button class="btn-outline-danger btn-sm">বাতিল</button></form>
                            @endif
                        </span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><p class="admin-empty-state">কোনো বুকিং নেই।</p></td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $bookings->links() }}</div>
@endsection

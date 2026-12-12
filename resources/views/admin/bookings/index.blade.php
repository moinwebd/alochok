@extends('layouts.dashboard')

@section('title', 'বুকিং — অ্যাডমিন')
@section('page_title', 'বুকিং')
@section('dashboard_area', 'admin')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">বুকিং</h1>
<form method="GET" action="{{ route('admin.bookings.index') }}" class="mt-4 flex flex-wrap gap-2">
    <select name="status" class="rounded-md border border-line px-3 py-2">
        <option value="">সব অবস্থা (অপেক্ষমাণ আগে)</option>
        <option value="requested" @selected(($status ?? null) === 'requested')>{{ __('ui.status.requested') }}</option><option value="confirmed" @selected(($status ?? null) === 'confirmed')>{{ __('ui.status.confirmed') }}</option><option value="completed" @selected(($status ?? null) === 'completed')>{{ __('ui.status.completed') }}</option><option value="cancelled" @selected(($status ?? null) === 'cancelled')>{{ __('ui.status.cancelled') }}</option><option value="expired" @selected(($status ?? null) === 'expired')>{{ __('ui.status.expired') }}</option>
    </select>
    <button type="submit" class="btn-outline btn-sm">ছাঁকুন</button>
</form>
<div class="mt-5 overflow-x-auto rounded-lg border border-line bg-white">
    <table class="w-full text-left text-sm">
        <thead><tr class="border-b border-line"><th class="px-4 py-3">বক্তা</th><th class="px-4 py-3">তারিখ</th><th class="px-4 py-3">জেলা</th><th class="px-4 py-3">আয়োজক</th><th class="px-4 py-3">অবস্থা</th><th class="px-4 py-3">কাজ</th></tr></thead>
        <tbody>
            @forelse($bookings as $booking)
                <tr class="border-b border-line">
                    <td class="px-4 py-3 font-semibold"><a href="{{ route('bookings.show', $booking) }}" class="text-emerald-800 underline">{{ $booking->speaker->name }}</a></td>
                    <td class="px-4 py-3">{{ $booking->date->format('d M Y') }}</td>
                    <td class="px-4 py-3">{{ $booking->district ?? '—' }}</td>
                    <td class="px-4 py-3">{{ $booking->organiser->name }}</td>
                    <td class="px-4 py-3">{{ __('ui.status.'.$booking->status) }}
                        @if($booking->status === 'requested' && $booking->hold_expires_at)
                            <br><span class="text-xs text-stone-500">ধরে-রাখা শেষ: {{ $booking->hold_expires_at->format('d M Y H:i') }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <span class="flex gap-1">
                            @if($booking->status === 'requested')
                                <form method="POST" action="{{ route('admin.bookings.confirm', $booking) }}">@csrf<button class="btn-primary btn-sm">নিশ্চিত</button></form>
                            @endif
                            @if($booking->status === 'confirmed' && ! $booking->date->isFuture())
                                <form method="POST" action="{{ route('admin.bookings.complete', $booking) }}">@csrf<button class="btn-outline btn-sm">সম্পন্ন</button></form>
                            @endif
                            @if(in_array($booking->status, ['requested', 'confirmed']))
                                <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}" class="flex gap-1">@csrf<input type="text" name="reason" required placeholder="কারণ *" class="w-28 rounded-md border border-line px-2 py-1"><button class="btn-outline-danger btn-sm">বাতিল</button></form>
                            @endif
                        </span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-6 text-center text-stone-500">কোনো বুকিং নেই।</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $bookings->links() }}</div>
@endsection

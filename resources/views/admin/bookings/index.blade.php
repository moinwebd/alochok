@extends('layouts.admin')

@section('title', 'বুকিং — অ্যাডমিন')
@section('content')
<h1 class="text-3xl font-bold text-emerald-950">বুকিং</h1>
<div class="mt-5 overflow-x-auto rounded-lg border border-line bg-white">
    <table class="w-full text-left text-sm">
        <thead><tr class="border-b border-line"><th class="px-4 py-3">বক্তা</th><th class="px-4 py-3">তারিখ</th><th class="px-4 py-3">আয়োজক</th><th class="px-4 py-3">অবস্থা</th><th class="px-4 py-3">কাজ</th></tr></thead>
        <tbody>
            @forelse($bookings as $booking)
                <tr class="border-b border-line">
                    <td class="px-4 py-3 font-semibold">{{ $booking->speaker->name }}</td>
                    <td class="px-4 py-3">{{ $booking->date->format('d M Y') }}</td>
                    <td class="px-4 py-3">{{ $booking->organiser->name }}</td>
                    <td class="px-4 py-3">{{ __('ui.status.'.$booking->status) }}</td>
                    <td class="px-4 py-3">
                        <span class="flex gap-1">
                            @if($booking->status === 'requested')
                                <form method="POST" action="{{ route('admin.bookings.confirm', $booking) }}">@csrf<button class="btn-primary btn-sm">নিশ্চিত</button></form>
                            @endif
                            @if($booking->status === 'confirmed')
                                <form method="POST" action="{{ route('admin.bookings.complete', $booking) }}">@csrf<button class="btn-outline btn-sm">সম্পন্ন</button></form>
                            @endif
                            @if(in_array($booking->status, ['requested', 'confirmed']))
                                <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}">@csrf<button class="btn-outline-danger btn-sm">বাতিল</button></form>
                            @endif
                        </span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-6 text-center text-stone-500">কোনো বুকিং নেই।</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $bookings->links() }}</div>
@endsection

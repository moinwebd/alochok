@props(['status'])

{{-- Small status pill: green approved/confirmed, amber pending,
     red rejected/urgent, neutral otherwise. --}}
@php
    $tone = match ($status) {
        'approved', 'confirmed', 'completed', 'published', 'resolved', 'verified' => 'green',
        'pending', 'requested', 'answered', 'waiting', 'offered' => 'amber',
        'rejected', 'cancelled', 'expired' => 'red',
        default => 'neutral',
    };
@endphp
<span class="admin-status-badge admin-status-{{ $tone }}">{{ __('ui.status.'.$status) }}</span>

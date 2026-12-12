@props(['label', 'value', 'href', 'icon', 'tone' => 'neutral', 'compact' => false])

{{-- Admin dashboard statistic card. Always a link to the real
     admin page (with its status filter) — never a dead number. --}}
<a href="{{ $href }}" @class(['admin-stat-card', 'admin-stat-card-compact' => $compact]) data-admin-stat="{{ $label }}">
    <span @class(['admin-stat-icon', 'admin-stat-icon-'.$tone])>
        <x-dashboard.icon :name="$icon" class="h-5 w-5" />
    </span>
    <span class="min-w-0">
        <span @class(['block font-bold leading-tight text-emerald-950', 'text-3xl' => ! $compact, 'text-2xl' => $compact])>{{ $value }}</span>
        <span class="mt-0.5 block text-sm font-semibold leading-snug text-stone-600">{{ $label }}</span>
    </span>
    <span class="admin-stat-dot admin-stat-dot-{{ $tone }}" aria-hidden="true"></span>
</a>

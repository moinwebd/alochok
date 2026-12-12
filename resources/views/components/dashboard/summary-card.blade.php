@props(['label', 'value', 'icon', 'note' => null, 'key' => null, 'href' => null])

@php $tag = $href ? 'a' : 'div'; @endphp
<{{ $tag }} @if($href) href="{{ $href }}" @endif
    class="dashboard-summary-card group"
    @if($key) data-summary="{{ $key }}" @endif>
    <span class="dashboard-summary-icon">
        <x-dashboard.icon :name="$icon" class="h-5 w-5" />
    </span>
    <span class="min-w-0">
        <span class="block text-sm font-semibold text-stone-600">{{ $label }}</span>
        <span class="mt-0.5 block text-3xl font-bold leading-tight text-emerald-950">{{ $value }}</span>
        @if($note)
            <span class="mt-0.5 block text-[13px] leading-snug text-stone-500">{{ $note }}</span>
        @endif
    </span>
</{{ $tag }}>

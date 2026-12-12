@props(['item'])

<a href="{{ $item['href'] }}"
   @if(! empty($item['navKey'])) data-dashboard-nav="{{ $item['navKey'] }}" @endif
   @class(['dashboard-nav-item', 'is-active' => $item['active']])
   @if($item['active']) aria-current="page" @endif
   title="{{ $item['label'] }}">
    <x-dashboard.icon :name="$item['icon']" class="h-5 w-5 shrink-0" />
    <span class="dashboard-nav-label min-w-0 flex-1 truncate">{{ $item['label'] }}</span>
    @if(($item['badge'] ?? 0) > 0)
        <span class="dashboard-nav-badge" @if(! empty($item['badgeKey'])) data-badge="{{ $item['badgeKey'] }}" @endif
              aria-label="{{ $item['badge'] }}টি {{ in_array($item['badgeKey'] ?? '', ['chat', 'notifications'], true) ? 'অপঠিত' : 'অপেক্ষমাণ' }}">{{ $item['badge'] }}</span>
    @endif
</a>

{{-- Simple Bengali prev/next pagination. Expects $paginator (a LengthAwarePaginator). --}}
@if(isset($paginator) && $paginator->hasPages())
    @php
        $bnDigits = fn ($n) => strtr((string) $n, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    @endphp
    <nav class="mt-4 flex flex-wrap items-center gap-2 text-sm" aria-label="পাতা বাছাই">
        @if($paginator->onFirstPage())
            <span class="btn-outline btn-sm pointer-events-none opacity-50" aria-disabled="true">আগের পাতা</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="btn-outline btn-sm" rel="prev">আগের পাতা</a>
        @endif
        <span class="text-stone-600">পাতা {{ $bnDigits($paginator->currentPage()) }} / {{ $bnDigits($paginator->lastPage()) }}</span>
        @if($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="btn-outline btn-sm" rel="next">পরের পাতা</a>
        @else
            <span class="btn-outline btn-sm pointer-events-none opacity-50" aria-disabled="true">পরের পাতা</span>
        @endif
    </nav>
@endif

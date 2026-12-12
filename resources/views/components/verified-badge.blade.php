{{--
    Verified badge + info button — the single source for the badge
    everywhere (speaker cards, profile page, dashboard, booking).

    The badge and its info icon render ONLY when the speaker is
    genuinely verified in the database. The info button opens the
    shared explanation popover that lives in layouts/app.blade.php
    (one instance for the whole page, so card containers can never
    clip it). Clicking the badge itself does nothing — only the
    info icon is interactive.
--}}
@props(['speaker', 'label' => 'যাচাইকৃত'])

@if($speaker->verified)
    <span class="inline-flex items-center gap-0.5">
        <span class="badge-verified" title="যাচাই করা হয়েছে @if($speaker->verified_at) — {{ $speaker->verified_at->format('d M Y') }} @endif">
            <svg class="inline h-3.5 w-3.5 align-[-2px]" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.7-9.3a1 1 0 00-1.4-1.4L9 10.6 7.7 9.3a1 1 0 00-1.4 1.4l2 2a1 1 0 001.4 0l4-4z" clip-rule="evenodd"/></svg>
            {{ $label }}
        </span>
        <button type="button" class="verified-info-btn" data-verified-info aria-haspopup="dialog" aria-label="যাচাইকৃত ব্যাজের অর্থ জানুন">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
        </button>
    </span>
@else
    <span class="badge-soft">যাচাই হয়নি</span>
@endif

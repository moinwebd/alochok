{{-- Facebook / WhatsApp share links. Plain URLs only — no JS,
     CSP-safe. Expects $shareUrl and $shareText. --}}
@php
    $facebookShare = 'https://www.facebook.com/sharer/sharer.php?u='.urlencode($shareUrl);
    $whatsappShare = 'https://wa.me/?text='.urlencode($shareText.' '.$shareUrl);
@endphp
<div class="flex flex-wrap items-center gap-2">
    <span class="text-sm font-medium text-stone-500">শেয়ার করুন:</span>
    <a href="{{ $facebookShare }}" target="_blank" rel="noopener" class="btn-outline btn-sm inline-flex items-center gap-1.5" aria-label="ফেসবুকে শেয়ার করুন">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.5 21v-7h2.4l.4-3h-2.8V9.1c0-.9.3-1.5 1.6-1.5h1.3V4.9c-.3 0-1.1-.1-2-.1-2 0-3.4 1.2-3.4 3.5V11H8.5v3H11v7h2.5Z"/></svg>
        ফেসবুক
    </a>
    <a href="{{ $whatsappShare }}" target="_blank" rel="noopener" class="btn-outline btn-sm inline-flex items-center gap-1.5" aria-label="হোয়াটসঅ্যাপে শেয়ার করুন">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 3a9 9 0 0 0-7.8 13.5L3 21l4.6-1.2A9 9 0 1 0 12 3Zm0 16.4c-1.5 0-2.9-.4-4.1-1.1l-.3-.2-2.7.7.7-2.6-.2-.3A7.4 7.4 0 1 1 12 19.4Zm4-5.5c-.2-.1-1.3-.6-1.5-.7-.2-.1-.4-.1-.5.1l-.7.9c-.1.2-.3.2-.5.1a6 6 0 0 1-3-2.6c-.2-.4.2-.4.6-1.2a.5.5 0 0 0 0-.5l-.7-1.6c-.2-.4-.4-.4-.5-.4h-.5c-.2 0-.4.1-.6.3-.9.9-1.1 2.2-.2 3.9a11.6 11.6 0 0 0 4.5 4c1.7.8 2.4.9 3.2.7.5-.1 1.3-.5 1.5-1 .2-.6.2-1 .1-1.1 0-.1-.2-.2-.4-.3Z"/></svg>
        হোয়াটসঅ্যাপ
    </a>
</div>

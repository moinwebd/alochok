{{--
    AdSense ad-slot position — DISABLED until the site is live and
    AdSense is approved. Nothing is rendered and no ad code is
    loaded. Premium profiles never show ads (see the check below),
    and neither does any other page while ads are disabled.
    To enable later: set ads.enabled=true in config and add the
    AdSense code here — only after live-site approval.
--}}
@if(config('ads.enabled') && ! ($hideOnPremium ?? false))
    <!-- AdSense slot: {{ $slot ?? 'default' }} -->
@endif

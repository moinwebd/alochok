{{-- Register the PWA service worker. Only on HTTPS or localhost
     (service workers require a secure context); silently skipped
     anywhere else so plain-HTTP local dev never errors. --}}
<script>
    if ('serviceWorker' in navigator &&
        (window.location.protocol === 'https:' ||
         window.location.hostname === 'localhost' ||
         window.location.hostname === '127.0.0.1')) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js').catch(function () {});
        });
    }
</script>

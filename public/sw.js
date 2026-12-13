/*
 * Alochok service worker (PWA).
 *
 * Caching rules — deliberately conservative:
 * - Static assets (built CSS/JS, images, favicons, manifest):
 *   cache-first, so repeat visits and offline opens are fast.
 * - Public pages only (home, directory, blog, info pages):
 *   network-first, falling back to the cached copy, then to the
 *   offline page.
 * - NEVER cached: anything authenticated or personal — dashboard,
 *   admin, chat, notifications, login/register, booking forms —
 *   and every non-GET request. Those always go to the network.
 *
 * Bump CACHE_VERSION whenever precached files change; old caches
 * are deleted on activate.
 */
var CACHE_VERSION = 'alochok-v2';
var STATIC_CACHE = CACHE_VERSION + '-static';
var PAGE_CACHE = CACHE_VERSION + '-pages';

var PRECACHE_URLS = [
    '/offline',
    '/manifest.webmanifest',
    '/images/logo.png',
    '/images/logo-light.png',
    '/images/app-icon.png',
    '/images/icon-192.png',
    '/images/icon-512.png',
    '/favicon.ico',
    '/favicon-32x32.png',
    '/apple-touch-icon.png'
];

// Public, non-personal pages that may be cached for offline reading.
var PUBLIC_PAGE_PREFIXES = [
    '/',
    '/bokta',
    '/blog',
    '/faka-tarik',
    '/jachaikivabe',
    '/amader-somporke',
    '/privacy-policy',
    '/shortaboli',
    '/jogajog'
];

// Never touch these — always straight to the network.
// Aligned with the real routes in routes/web.php (audit LOW):
// notifications are /biggopti, waitlist is /opekkha, questions are
// /proshno, email verification is /email/*. POST-only sub-paths of
// the public profile (/bokta/{slug}/booking etc.) are never GET
// navigations, so they need no entry here.
var PRIVATE_PREFIXES = [
    '/bokta/dashboard',
    '/bokta/calendar',
    '/bokta/profile',
    '/bokta/import',
    '/bokta/premium',
    '/bokta/report',
    '/ayojok',
    '/chat',
    '/biggopti',
    '/login',
    '/nibondhon',
    '/logout',
    '/forgot-password',
    '/reset-password',
    '/user',
    '/email',
    '/abedon',
    '/booking',
    '/opekkha',
    '/proshno'
];

function isPrivatePath(pathname) {
    // Admin lives under a secret slug; its pages are marked noindex
    // and must never be cached. The slug itself is unknown here, so
    // rely on the private list plus a no-store response check below.
    return PRIVATE_PREFIXES.some(function (prefix) {
        return pathname === prefix || pathname.indexOf(prefix + '/') === 0;
    });
}

function isPublicPage(pathname) {
    if (isPrivatePath(pathname)) return false;
    return PUBLIC_PAGE_PREFIXES.some(function (prefix) {
        return prefix === '/'
            ? pathname === '/'
            : pathname === prefix || pathname.indexOf(prefix + '/') === 0;
    });
}

function isStaticAsset(url) {
    return url.pathname.indexOf('/build/') === 0 ||
        url.pathname.indexOf('/images/') === 0 ||
        url.pathname.indexOf('/favicon') === 0 ||
        url.pathname === '/apple-touch-icon.png' ||
        url.pathname === '/manifest.webmanifest' ||
        /\.(css|js|png|jpg|jpeg|webp|svg|ico|woff2?)$/.test(url.pathname);
}

self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(STATIC_CACHE)
            .then(function (cache) { return cache.addAll(PRECACHE_URLS); })
            .then(function () { return self.skipWaiting(); })
    );
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys().then(function (keys) {
            return Promise.all(keys.map(function (key) {
                if (key.indexOf(CACHE_VERSION) !== 0) {
                    return caches.delete(key);
                }
            }));
        }).then(function () { return self.clients.claim(); })
    );
});

self.addEventListener('fetch', function (event) {
    var request = event.request;
    if (request.method !== 'GET') return;

    var url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    // Static assets: cache-first.
    if (isStaticAsset(url)) {
        event.respondWith(
            caches.match(request).then(function (cached) {
                if (cached) return cached;
                return fetch(request).then(function (response) {
                    if (response.ok) {
                        var copy = response.clone();
                        caches.open(STATIC_CACHE).then(function (cache) {
                            cache.put(request, copy);
                        });
                    }
                    return response;
                });
            })
        );
        return;
    }

    // Page navigations: network-first for public pages only.
    if (request.mode === 'navigate') {
        if (!isPublicPage(url.pathname)) return; // private: network only
        event.respondWith(
            fetch(request).then(function (response) {
                // Never store authenticated/personal responses, even
                // on a public URL (e.g. home while logged in shows
                // personal header state — cache only clean copies).
                var cacheControl = response.headers.get('Cache-Control') || '';
                if (response.ok && cacheControl.indexOf('no-store') === -1 &&
                    cacheControl.indexOf('private') === -1) {
                    var copy = response.clone();
                    caches.open(PAGE_CACHE).then(function (cache) {
                        cache.put(request, copy);
                    });
                }
                return response;
            }).catch(function () {
                return caches.match(request).then(function (cached) {
                    return cached || caches.match('/offline');
                });
            })
        );
    }
});

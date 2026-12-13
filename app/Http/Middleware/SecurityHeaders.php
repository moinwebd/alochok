<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security headers on every response (audit M1).
 *
 * The CSP is written for what the site actually loads today:
 * - inline <script>/<style> blocks exist (PWA register, dashboard,
 *   blog editor, error pages), so script/style keep 'unsafe-inline';
 *   everything else is pinned down (object-src none, base-uri and
 *   form-action self, frame-ancestors none).
 * - Google Fonts CSS + font files.
 * - Demo videos are YouTube-nocookie iframes on the profile page.
 * - Blog bodies may contain external https images.
 * HSTS is sent only on HTTPS requests, so local http development
 * and the pre-SSL launch state never lock a browser into https.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $connect = "'self'";
        if (app()->environment('local')) {
            // Vite dev-server HMR websocket / asset origin.
            $connect .= ' ws://localhost:* wss://localhost:* http://localhost:* https://localhost:*';
        }

        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline'",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "font-src 'self' data: https://fonts.gstatic.com",
            "img-src 'self' data: https:",
            "media-src 'self' https:",
            "frame-src https://www.youtube-nocookie.com https://www.youtube.com",
            "connect-src {$connect}",
            "worker-src 'self'",
            "manifest-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);

        $response->headers->set('Content-Security-Policy', $csp);
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}

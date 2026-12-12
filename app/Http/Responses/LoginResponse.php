<?php

namespace App\Http\Responses;

use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

/**
 * Role-aware post-login redirect.
 * - admin (only via non-/login flows) -> admin dashboard
 * - speaker -> speaker dashboard, organiser -> organiser dashboard
 * - anyone else -> homepage
 */
class LoginResponse implements LoginResponseContract
{
    public function toResponse($request)
    {
        $user = $request->user();

        if ($user?->isAdmin()) {
            $intended = $request->session()->pull('url.intended');
            if (is_string($intended) && $this->isAdminUrl($intended, $request->getHost())) {
                return redirect()->to($intended);
            }
            return redirect()->route('admin.dashboard');
        }

        // Honour the page the user was heading to (e.g. /abedon or
        // /chat from a footer link), as long as it is on this site.
        $intended = $request->session()->pull('url.intended');
        if (is_string($intended) && $this->isLocalUrl($intended, $request->getHost())) {
            return redirect()->to($intended);
        }

        if ($user?->isSpeaker() || $user?->isAssistant()) {
            return redirect()->route('speaker.dashboard');
        }

        if ($user?->isOrganiser()) {
            return redirect()->route('organiser.dashboard');
        }

        return redirect()->route('home');
    }

    private function isLocalUrl(string $url, ?string $host = null): bool
    {
        $urlHost = parse_url($url, PHP_URL_HOST);
        if ($urlHost === null || $urlHost === '') {
            return str_starts_with($url, '/');
        }

        return strtolower($urlHost) === strtolower($host ?? request()->getHost());
    }

    private function isAdminUrl(string $url, ?string $host = null): bool
    {
        $path = parse_url($url, PHP_URL_PATH) ?? '';
        $prefix = '/'.config('admin.path');
        if ($path !== $prefix && ! str_starts_with($path, $prefix.'/')) {
            return false;
        }
        $urlHost = parse_url($url, PHP_URL_HOST);
        if ($urlHost === null || $urlHost === '') {
            return true;
        }
        return strtolower($urlHost) === strtolower($host ?? request()->getHost());
    }
}

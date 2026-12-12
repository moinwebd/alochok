<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\ChatThread;
use App\Models\Speaker;
use App\Models\User;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $notifications = $user->notifications()->paginate(20);
        $unreadCount = $user->unreadNotifications()->count();
        $targets = $notifications->mapWithKeys(
            fn ($n) => [$n->id => $this->targetUrl($user, $n->data ?? [])]
        )->all();

        return view('notifications.index', compact('notifications', 'unreadCount', 'targets'));
    }

    /** "দেখুন": mark read first, then go to the target. */
    public function open(Request $request, string $id)
    {
        $user = $request->user();
        $notification = $user->notifications()->findOrFail($id);
        $notification->markAsRead();

        return redirect($this->targetUrl($user, $notification->data ?? [])
            ?? route('notifications.index'));
    }

    public function read(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();
        return back();
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();
        return back();
    }

    /**
     * Where a notification leads. Resolved at click time (not
     * stored) so stale stored URLs cannot 404: a speaker who has
     * since been unpublished, a hold-expired notice that pointed
     * at the public profile, etc. all land somewhere real. Access
     * is also re-checked at click time: someone who has lost
     * access (e.g. a former assistant) lands on their own
     * dashboard instead of a 403 page.
     */
    public function targetUrl(User $user, array $data): ?string
    {
        $type = $data['type'] ?? '';

        // Admin queue notices go to the queue, not the booking.
        if ($user->isAdmin() && in_array($type, ['payment_recorded', 'review_submitted'], true)) {
            return $type === 'payment_recorded'
                ? route('admin.payments.index')
                : route('admin.reviews.index');
        }

        // A question for the speaker lives in the dashboard's
        // questions section.
        if ($type === 'question_asked') {
            return route('speaker.dashboard').'#questions';
        }

        // Chat goes to the thread — only if the user can still
        // open it; otherwise fall back instead of hitting a 403.
        if (! empty($data['thread_id'])) {
            $thread = ChatThread::with('speaker')->find($data['thread_id']);
            if ($thread) {
                $canAccess = $user->isAdmin()
                    || $thread->organiser_id === $user->id
                    || ($thread->speaker && $user->managesSpeaker($thread->speaker));

                return $canAccess
                    ? route('chat.show', $thread->id)
                    : $this->fallbackUrl($user);
            }
        }

        // Anything about a booking goes to the booking itself —
        // including hold-expired and payment/review notices whose
        // stored URL pointed at the (possibly unpublished) profile.
        // Again only with current access; a former assistant or a
        // non-party falls back to their own dashboard.
        if (! empty($data['booking_id'])) {
            $booking = Booking::with('speaker')->find($data['booking_id']);
            if ($booking) {
                $canAccess = $user->isAdmin()
                    || $booking->organiser_id === $user->id
                    || ($booking->speaker && $user->managesSpeaker($booking->speaker));

                return $canAccess
                    ? route('bookings.show', $booking->id)
                    : $this->fallbackUrl($user);
            }
        }

        switch (true) {
            case $type === 'booking_hold_expired':
                return route('organiser.dashboard');
            case $type === 'waitlist_offered':
                return route('organiser.dashboard');
            case $type === 'reverify_due':
            case str_starts_with($type, 'verification_'):
                return route('speaker.dashboard');
            case str_starts_with($type, 'question_'):
                return route('organiser.dashboard');
            case $type === 'report_resolved' || $type === 'report_dismissed':
                return route('home');
            case str_starts_with($type, 'premium_'):
                return $user->isAdmin()
                    ? route('admin.premium.requests')
                    : route('speaker.premium.index');
            case $type === 'payment_recorded' || $type === 'payment_refund_decision':
                return $user->isAdmin() ? route('admin.payments.index') : route('organiser.dashboard');
            case $type === 'review_submitted':
                return $user->isAdmin() ? route('admin.reviews.index') : route('organiser.dashboard');
        }

        $url = $data['url'] ?? null;
        if (is_string($url) && $url !== '') {
            // Stored URLs from before the booking-calendar split
            // pointed at dashboard sections; send them to the new
            // calendar page (same section) instead of a dead anchor.
            if (preg_match('~/bokta/dashboard/?#(calendar|requests)$~', $url, $m)) {
                return route('speaker.calendar').'#'.$m[1];
            }

            // A stored public-profile URL 404s once the speaker is
            // unpublished/unverified — fall back to the dashboard.
            if (preg_match('~/bokta/([^/?#]+)~', $url, $m)) {
                $speaker = Speaker::where('slug', urldecode($m[1]))->first();
                if (! $speaker || $speaker->status !== 'published' || ! $speaker->verified) {
                    return $this->fallbackUrl($user);
                }
            }

            // Only same-host/relative stored URLs are honoured. An
            // external (or scheme-relative / javascript:) URL in
            // stored data is ignored — never an open redirect.
            return $this->sameHostPath($url);
        }

        return null;
    }

    /** The user's own dashboard — the safe landing when access is gone. */
    private function fallbackUrl(User $user): string
    {
        if ($user->isAdmin()) {
            return route('admin.dashboard');
        }
        if ($user->isSpeaker() || $user->isAssistant()
            || $user->speaker()->exists() || $user->assistedSpeakers()->exists()) {
            return route('speaker.dashboard');
        }
        if ($user->isOrganiser()) {
            return route('organiser.dashboard');
        }

        return route('notifications.index');
    }

    /**
     * Reduce a stored URL to a same-host path, or null if it points
     * anywhere else. Relative paths pass through; absolute URLs are
     * kept only when their host matches this app's host.
     */
    private function sameHostPath(string $url): ?string
    {
        $url = trim($url);
        if ($url === '' || str_contains($url, '\\')) {
            return null;
        }
        // Relative path (but not protocol-relative "//evil.example").
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return $url;
        }
        $parts = parse_url($url);
        if (! $parts || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || empty($parts['host'])) {
            return null;
        }
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST)
            ?: parse_url(url('/'), PHP_URL_HOST);
        if (! $appHost || strcasecmp($parts['host'], $appHost) !== 0) {
            return null;
        }
        $path = $parts['path'] ?? '/';
        if (! empty($parts['query'])) {
            $path .= '?'.$parts['query'];
        }
        if (! empty($parts['fragment'])) {
            $path .= '#'.$parts['fragment'];
        }

        return $path;
    }
}

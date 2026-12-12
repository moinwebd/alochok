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
     * at the public profile, etc. all land somewhere real.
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

        // Chat goes to the thread (if it still exists).
        if (! empty($data['thread_id']) && ChatThread::whereKey($data['thread_id'])->exists()) {
            return route('chat.show', $data['thread_id']);
        }

        // Anything about a booking goes to the booking itself —
        // including hold-expired and payment/review notices whose
        // stored URL pointed at the (possibly unpublished) profile.
        if (! empty($data['booking_id']) && Booking::whereKey($data['booking_id'])->exists()) {
            return route('bookings.show', $data['booking_id']);
        }

        switch (true) {
            case $type === 'booking_hold_expired':
                return route('organiser.dashboard');
            case $type === 'waitlist_offered':
                return route('organiser.dashboard');
            case $type === 'reverify_due':
            case str_starts_with($type, 'verification_'):
                return route('speaker.dashboard');
            case $type === 'question_asked':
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
        if ($url) {
            // A stored public-profile URL 404s once the speaker is
            // unpublished/unverified — fall back to the dashboard.
            if (preg_match('~/bokta/([^/?#]+)~', $url, $m)) {
                $speaker = Speaker::where('slug', urldecode($m[1]))->first();
                if (! $speaker || $speaker->status !== 'published' || ! $speaker->verified) {
                    return $user->isAdmin()
                        ? route('admin.dashboard')
                        : ($user->isSpeaker() || $user->isAssistant()
                            ? route('speaker.dashboard')
                            : route('organiser.dashboard'));
                }
            }

            return $url;
        }

        return null;
    }
}

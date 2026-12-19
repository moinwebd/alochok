<?php

namespace App\Providers;

use App\Models\BookingPayment;
use App\Models\PremiumRequest;
use App\Models\Speaker;
use App\Observers\SpeakerDirectoryCacheObserver;
use App\Models\User;
use App\Notifications\DecisionNotification;
use App\Support\SafeNotify;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Bengali-only (Moin, 12 Dec 2026): the English toggle and
        // translation function were removed. Force bn regardless of
        // any leftover session/cookie from when switching existed.
        App::setLocale('bn');

        $this->registerRateLimiters();
        // Directory ranking cache invalidation (audit H8).
        Speaker::observe(SpeakerDirectoryCacheObserver::class);
        PremiumRequest::observe(SpeakerDirectoryCacheObserver::class);
        $this->registerPaymentAdminNotifications();
    }

    /**
     * One named limiter per action. The old inline `throttle:10,1`
     * style keyed authenticated users by user id ONLY, so every
     * throttled route shared one counter — ten chat messages made
     * the next question/review/payment request fail with 429.
     * Named limiters key by limiter name + user id, so each action
     * has its own budget (guests fall back to IP).
     */
    private function registerRateLimiters(): void
    {
        $perUser = fn (string $action, int $perMinute) => RateLimiter::for(
            $action,
            fn (Request $request) => Limit::perMinute($perMinute)
                ->by($action.':'.($request->user()?->id ?? $request->ip()))
        );

        $perUser('chat-messages', 10);
        $perUser('booking-requests', 10);
        $perUser('waitlist-joins', 10);
        $perUser('payment-records', 10);
        $perUser('review-submissions', 5);
        $perUser('question-submissions', 5);
        $perUser('premium-requests', 5);
        $perUser('speaker-applications', 5);
        $perUser('registrations', 10);
        // Contact form is public and bot-targeted (spam, 19 Dec
        // 2026): at most 3 messages per IP per 10 minutes and 5
        // per email address per hour — far above any real need.
        RateLimiter::for('contact-messages', fn (Request $request) => [
            Limit::perMinutes(10, 3)->by('contact-ip:'.$request->ip()),
            Limit::perHour(5)->by('contact-email:'.mb_strtolower(trim((string) $request->input('email')))),
        ]);
        $perUser('profile-reports', 5);
        $perUser('password-confirmations', 6);
        // Speaker-area actions (each its own budget, as above).
        $perUser('question-answers', 20);
        $perUser('question-consents', 20);
        $perUser('booking-confirmations', 20);
        $perUser('meeting-links', 20);
        $perUser('schedule-blocks', 20);
        $perUser('booking-cancellations', 20);
        $perUser('speaker-profile-updates', 10);
        $perUser('speaker-imports', 10);
    }

    /**
     * Admin queue visibility for advance-payment records. The
     * record action itself lives in the speaker-area controller,
     * so the notification hangs off the model event here (shared
     * infrastructure) instead of that controller:
     *  - a new pending record notifies every admin;
     *  - approving a payment whose booking is already cancelled
     *    notifies admins that a refund decision is needed.
     */
    private function registerPaymentAdminNotifications(): void
    {
        BookingPayment::created(function (BookingPayment $payment) {
            if ($payment->status !== 'pending') {
                return;
            }
            $booking = $payment->booking()->with('speaker.user', 'speaker.assistant')->first();
            // The speaker side (owner + assistant, whoever did not
            // record it) already gets its own notice from the
            // record action — an admin among them is not notified
            // twice. The TrxID stays behind the admin login and
            // never goes in the mail (19 Dec 2026).
            $speakerSideIds = collect([$booking?->speaker?->user, $booking?->speaker?->assistant])
                ->filter(fn ($recipient) => $recipient && $recipient->id !== $payment->recorded_by)
                ->pluck('id');
            $admins = User::where('is_admin', true)->whereNull('disabled_at')
                ->whereNotIn('id', $speakerSideIds)->get();
            foreach ($admins as $admin) {
                SafeNotify::send($admin, new DecisionNotification(
                    'payment_recorded',
                    'নতুন অগ্রিম পেমেন্টের রেকর্ড যাচাই বাকি',
                    ($booking?->speaker?->name ?? 'বক্তা').' — '
                        .($booking?->date?->format('d M Y') ?? '—')
                        .' তারিখের অনুষ্ঠানের জন্য ৳'.number_format($payment->amount_bdt)
                        .' ('.($payment->paymentMethodLabel() ?? $payment->payment_method)
                        .') অগ্রিমের রেকর্ড জমা হয়েছে। অ্যাডমিন প্যানেলে যাচাই করে অনুমোদন করুন।',
                    route('admin.payments.index'),
                    ['booking_id' => $payment->booking_id, 'payment_id' => $payment->id],
                ));
            }
        });

        BookingPayment::updated(function (BookingPayment $payment) {
            if (! $payment->wasChanged('status') || $payment->status !== 'approved') {
                return;
            }
            $booking = $payment->booking()->with('speaker')->first();
            if (! $booking || $booking->status !== 'cancelled') {
                return;
            }
            foreach (User::where('is_admin', true)->whereNull('disabled_at')->get() as $admin) {
                SafeNotify::send($admin, new DecisionNotification(
                    'payment_refund_decision',
                    'বাতিল বুকিংয়ে অনুমোদিত পেমেন্ট — ফেরতের সিদ্ধান্ত দরকার',
                    ($booking->speaker?->name ?? 'বক্তা').' — বাতিল হওয়া বুকিংয়ে ৳'
                        .number_format($payment->amount_bdt)
                        .' অগ্রিম অনুমোদিত হয়েছে। ফেরত দেওয়া হবে কি না সিদ্ধান্ত নিন।',
                    route('bookings.show', $booking->id),
                    ['booking_id' => $booking->id, 'payment_id' => $payment->id],
                ));
            }
        });
    }
}

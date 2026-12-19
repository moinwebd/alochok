<?php

namespace App\Http\Controllers\Speaker;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Speaker\Concerns\ResolvesSpeakerProfile;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\PremiumPlan;
use App\Models\PremiumRequest;
use App\Models\User;
use App\Notifications\DecisionNotification;
use App\Support\SafeNotify;
use App\Support\DirectoryRanking;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Premium for the speaker's own profile. Requesting needs a verified,
 * published, non-sample profile; approval happens only after the admin
 * verifies the manual bKash/Nagad payment. Prices shown here are DRAFT
 * until the real ones are finalised before launch.
 */
class PremiumController extends Controller
{
    use ResolvesSpeakerProfile;

    public function index(Request $request)
    {
        [$speaker, $redirect] = $this->speakerOrRedirect($request);
        if ($redirect) {
            return $redirect;
        }
        if ($denied = $this->assistantDenied($request, $speaker)) {
            return $denied;
        }

        $plans = PremiumPlan::active()->orderBy('price_bdt')->get();
        $requests = $speaker->premiumRequests()->with('plan')->latest()->paginate(10);
        $active = $speaker->activePremiumRequest();
        $pending = $speaker->premiumRequests()->pending()->latest()->first();
        // An approved request whose expiry has passed is expired, not
        // still "approved" — the page must say so and invite renewal.
        $expiredPremium = $active ? null : $speaker->premiumRequests()
            ->where(function ($q) {
                $q->where('status', 'expired')
                    ->orWhere(fn ($q) => $q->where('status', 'approved')
                        ->whereNotNull('expires_at')
                        ->where('expires_at', '<=', now()));
            })
            ->latest('expires_at')->first();
        $premiumBasicsMissing = DirectoryRanking::premiumEligibilityMissing($speaker);

        $managedSpeakers = $this->managedSpeakers($request->user());

        return view('speaker.premium.index', compact('speaker', 'plans', 'requests', 'active', 'pending', 'expiredPremium', 'premiumBasicsMissing', 'managedSpeakers'));
    }

    public function store(Request $request)
    {
        [$speaker, $redirect] = $this->speakerOrRedirect($request);
        if ($redirect) {
            return $redirect;
        }
        // H7: premium purchase is owner-only (assistants denied).
        if ($denied = $this->assistantDenied($request, $speaker)) {
            return $denied;
        }
        // H5: never take money for a strip placement that cannot
        // happen. Full eligibility (published + verified + not
        // sample + photo/bio/topics/fee basics) is checked BEFORE
        // any payment record exists, naming what is missing.
        $missing = DirectoryRanking::premiumEligibilityMissing($speaker);
        if ($missing !== []) {
            return back()->withErrors(['premium' =>
                'প্রিমিয়াম কেনার আগে প্রোফাইলের এই অংশগুলো সম্পন্ন করুন: '.implode(', ', $missing)
                .'। এগুলো ছাড়া প্রিমিয়াম তালিকায় প্রোফাইল দেখানো যাবে না, তাই এখন টাকা নেওয়া হচ্ছে না।',
            ])->withInput();
        }
        // Payee-number gate (same as booking payments): no record
        // for a method whose receiving number is unpublished.
        if (! \App\Support\PaymentGate::configured($request->input('payment_method'))) {
            return back()->withErrors(['payment_method' => \App\Support\PaymentGate::blockedMessage()])->withInput();
        }
        $request->merge(['trx_id' => \App\Support\TrxId::normalize($request->input('trx_id'))]);

        $data = $request->validate([
            'premium_plan_id' => 'required|exists:premium_plans,id',
            'payment_method' => 'required|in:bkash,nagad',
            'trx_id' => [
                'required', 'string', 'max:100',
                \Illuminate\Validation\Rule::unique('premium_requests', 'trx_id')
                    ->where(fn ($q) => $q->where('payment_method', $request->input('payment_method'))
                        ->where('status', '!=', 'rejected')),
                // Cross-table: the same method+TrxID cannot already
                // be a booking-payment record (rejected may retry).
                \Illuminate\Validation\Rule::unique('booking_payments', 'trx_id')
                    ->where(fn ($q) => $q->where('payment_method', $request->input('payment_method'))
                        ->where('status', '!=', 'rejected')),
            ],
        ], [
            'trx_id.unique' => 'এই TrxID দিয়ে আগেই একটি প্রিমিয়াম অনুরোধ করা হয়েছে।',
        ]);

        $plan = PremiumPlan::findOrFail($data['premium_plan_id']);
        if (! $plan->is_active) {
            return back()->withErrors(['premium_plan_id' => 'এই প্ল্যানটি এখন সক্রিয় নয়।'])->withInput();
        }

        // Renewing while still premium is allowed — approval extends
        // the current expiry. But only one pending request at a time.
        $exists = $speaker->premiumRequests()->pending()->exists();
        if ($exists) {
            return back()->withErrors(['premium' => 'একটি প্রিমিয়াম অনুরোধ ইতিমধ্যে অপেক্ষমাণ আছে — সেটি নিষ্পত্তি হলে আবার অনুরোধ করুন।'])->withInput();
        }

        try {
            $premiumRequest = PremiumRequest::create([
            'speaker_id' => $speaker->id,
            'premium_plan_id' => $plan->id,
            'user_id' => $request->user()->id,
            'status' => 'pending',
            'payment_method' => $data['payment_method'],
            'trx_id' => $data['trx_id'],
            'price_bdt' => $plan->price_bdt,
            'duration_days' => $plan->duration_days,
            ]);
        } catch (\Illuminate\Database\QueryException) {
            return back()->withErrors(['trx_id' => 'এই TrxID দিয়ে আগেই একটি প্রিমিয়াম অনুরোধ করা হয়েছে।'])->withInput();
        }
        ActivityLog::record($request->user(), 'premium.requested', $speaker, [
            'plan' => $plan->name, 'trx_id' => $data['trx_id'],
        ]);

        // Tell every active admin at once (queued mail + in-app),
        // so the payment does not wait unseen. The TrxID stays
        // behind the admin login — never in the mail.
        User::where('is_admin', true)->whereNull('disabled_at')->each(
            fn (User $admin) => SafeNotify::send($admin, new DecisionNotification(
                'premium_request_submitted',
                'নতুন প্রিমিয়াম অনুরোধ জমা হয়েছে',
                $speaker->name.' — '.$plan->name.' প্ল্যানের জন্য ৳'.number_format($plan->price_bdt)
                    .' ('.(PremiumRequest::PAYMENT_METHODS[$data['payment_method']] ?? $data['payment_method'])
                    .') প্রিমিয়াম অনুরোধ জমা হয়েছে। অ্যাডমিন প্যানেলে পেমেন্ট যাচাই করে অনুমোদন করুন।',
                route('admin.premium.requests'),
                ['premium_request_id' => $premiumRequest->id, 'speaker_id' => $speaker->id],
            ))
        );

        return back()->with('status', 'প্রিমিয়াম অনুরোধ পাঠানো হয়েছে। অ্যাডমিন পেমেন্ট যাচাই করে অনুমোদন করবেন।');
    }

    /** Monthly visit + booking report — a premium benefit. */
    public function report(Request $request)
    {
        [$speaker, $redirect] = $this->speakerOrRedirect($request);
        if ($redirect) {
            return $redirect;
        }
        if ($denied = $this->assistantDenied($request, $speaker)) {
            return $denied;
        }

        $month = $this->parseReportMonth($request->input('month'));
        $from = $month->copy()->startOfMonth();
        $to = $month->copy()->endOfMonth();

        $allBookings = Booking::with('payments')
            ->where('speaker_id', $speaker->id)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('date')->orderBy('id')->get();
        // The list is capped for display; the counts below still
        // cover every booking in the month.
        $bookings = $allBookings->take(50);

        $stats = [
            'month' => $month,
            'month_label' => $this->bengaliMonthLabel($month),
            'views' => $speaker->views_count,
            'total' => $allBookings->count(),
            'confirmed' => $allBookings->where('status', 'confirmed')->count(),
            'completed' => $allBookings->where('status', 'completed')->count(),
            'cancelled' => $allBookings->where('status', 'cancelled')->count(),
            'requested' => $allBookings->where('status', 'requested')->count(),
            'expired' => $allBookings->where('status', 'expired')->count(),
            // Cancelled/expired bookings' advances are refund
            // territory, not earnings — exclude them from the total.
            'approved_payments' => $allBookings
                ->reject(fn ($b) => in_array($b->status, ['cancelled', 'expired'], true))
                ->flatMap->payments->where('status', 'approved')->sum('amount_bdt'),
            'is_premium' => $speaker->isPremium(),
        ];

        $managedSpeakers = $this->managedSpeakers($request->user());

        return view('speaker.premium.report', compact('speaker', 'stats', 'bookings', 'managedSpeakers'));
    }

    /**
     * Assistant scope (audit H7): premium purchase and payment
     * reports are the speaker's own money decisions — owner only.
     */
    private function assistantDenied(Request $request, $speaker)
    {
        if (! $request->user()->assistsSpeaker($speaker)) {
            return null;
        }

        return redirect()->route('speaker.dashboard')
            ->withErrors(['premium' => 'সহকারী হিসেবে প্রিমিয়াম কেনা বা পেমেন্ট রিপোর্ট দেখা যায় না — এগুলো বক্তা নিজে করবেন।']);
    }

    /**
     * Strict YYYY-MM only. Anything else — a full date such as
     * 2026-02-30 (which lenient parsing silently rolls into March),
     * garbage, or a future month — falls back to the current month.
     */
    private function parseReportMonth($value): Carbon
    {
        $current = today()->startOfMonth();
        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})$/', trim($value), $m)) {
            return $current;
        }
        $year = (int) $m[1];
        $month = (int) $m[2];
        if (! checkdate($month, 1, $year)) {
            return $current;
        }
        $parsed = Carbon::create($year, $month, 1)->startOfMonth();

        return $parsed->greaterThan($current) ? $current : $parsed;
    }

    /** Bengali month name + Bengali-digit year, e.g. "ডিসেম্বর ২০২৬". */
    private function bengaliMonthLabel(Carbon $month): string
    {
        $names = [1 => 'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন',
            'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
        $year = strtr((string) $month->year, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);

        return $names[$month->month].' '.$year;
    }
}

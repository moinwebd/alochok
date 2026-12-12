<?php

namespace App\Http\Controllers\Speaker;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Speaker\Concerns\ResolvesSpeakerProfile;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\PremiumPlan;
use App\Models\PremiumRequest;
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
        $premiumBasicsMissing = $active
            ? DirectoryRanking::premiumBasicsMissing($speaker)
            : [];

        $managedSpeakers = $this->managedSpeakers($request->user());

        return view('speaker.premium.index', compact('speaker', 'plans', 'requests', 'active', 'pending', 'expiredPremium', 'premiumBasicsMissing', 'managedSpeakers'));
    }

    public function store(Request $request)
    {
        [$speaker, $redirect] = $this->speakerOrRedirect($request);
        if ($redirect) {
            return $redirect;
        }
        if (! $speaker->verified) {
            return back()->withErrors(['premium' => 'শুধু যাচাইকৃত প্রোফাইলের জন্য প্রিমিয়াম অনুরোধ করা যায়।'])->withInput();
        }
        // Never take money for a strip placement that cannot happen:
        // sample profiles are not real speakers, and an unpublished
        // profile cannot appear in the premium strip at all.
        if ($speaker->is_sample) {
            return back()->withErrors(['premium' => 'নমুনা প্রোফাইলের জন্য প্রিমিয়াম কেনা যায় না — এটি পরীক্ষার জন্য তৈরি, আসল বক্তার প্রোফাইল নয়।'])->withInput();
        }
        if ($speaker->status !== 'published') {
            return back()->withErrors(['premium' => 'প্রোফাইল প্রকাশিত না হলে প্রিমিয়াম কেনা যাবে না — আগে প্রোফাইল প্রকাশ করুন, তারপর প্রিমিয়াম অনুরোধ করুন।'])->withInput();
        }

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

        PremiumRequest::create([
            'speaker_id' => $speaker->id,
            'premium_plan_id' => $plan->id,
            'user_id' => $request->user()->id,
            'status' => 'pending',
            'payment_method' => $data['payment_method'],
            'trx_id' => $data['trx_id'],
            'price_bdt' => $plan->price_bdt,
            'duration_days' => $plan->duration_days,
        ]);
        ActivityLog::record($request->user(), 'premium.requested', $speaker, [
            'plan' => $plan->name, 'trx_id' => $data['trx_id'],
        ]);

        return back()->with('status', 'প্রিমিয়াম অনুরোধ পাঠানো হয়েছে। অ্যাডমিন পেমেন্ট যাচাই করে অনুমোদন করবেন।');
    }

    /** Monthly visit + booking report — a premium benefit. */
    public function report(Request $request)
    {
        [$speaker, $redirect] = $this->speakerOrRedirect($request);
        if ($redirect) {
            return $redirect;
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

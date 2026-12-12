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
 * Premium for the speaker's own profile. Requesting needs a verified
 * profile; approval happens only after the admin verifies the manual
 * bKash/Nagad payment. Prices shown here are DRAFT until Moin sets
 * the real ones.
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
        $premiumBasicsMissing = $active
            ? DirectoryRanking::premiumBasicsMissing($speaker)
            : [];

        $managedSpeakers = $this->managedSpeakers($request->user());

        return view('speaker.premium.index', compact('speaker', 'plans', 'requests', 'active', 'premiumBasicsMissing', 'managedSpeakers'));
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

        $month = $this->parseMonth($request->input('month'));
        if ($month->greaterThan(today()->startOfMonth())) {
            $month = today()->startOfMonth();
        }
        $from = $month->copy()->startOfMonth();
        $to = $month->copy()->endOfMonth();

        $bookings = Booking::where('speaker_id', $speaker->id)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])->get();

        $stats = [
            'month' => $month,
            'views' => $speaker->views_count,
            'total' => $bookings->count(),
            'confirmed' => $bookings->where('status', 'confirmed')->count(),
            'completed' => $bookings->where('status', 'completed')->count(),
            'cancelled' => $bookings->where('status', 'cancelled')->count(),
            'requested' => $bookings->where('status', 'requested')->count(),
            'expired' => $bookings->where('status', 'expired')->count(),
            'approved_payments' => $bookings->flatMap->payments->where('status', 'approved')->sum('amount_bdt'),
            'is_premium' => $speaker->isPremium(),
        ];

        $managedSpeakers = $this->managedSpeakers($request->user());

        return view('speaker.premium.report', compact('speaker', 'stats', 'bookings', 'managedSpeakers'));
    }

}

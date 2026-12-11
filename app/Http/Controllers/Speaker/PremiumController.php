<?php

namespace App\Http\Controllers\Speaker;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\PremiumPlan;
use App\Models\PremiumRequest;
use App\Models\Speaker;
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
    public function index(Request $request)
    {
        $speaker = $this->speakerFor($request->user());
        abort_unless($speaker, 404);

        $plans = PremiumPlan::active()->orderBy('price_bdt')->get();
        $requests = $speaker->premiumRequests()->with('plan')->latest()->paginate(10);
        $active = $speaker->activePremiumRequest();

        return view('speaker.premium.index', compact('speaker', 'plans', 'requests', 'active'));
    }

    public function store(Request $request)
    {
        $speaker = $this->speakerFor($request->user());
        abort_unless($speaker, 404);
        abort_unless($speaker->verified, 422, 'শুধু যাচাইকৃত প্রোফাইলের জন্য প্রিমিয়াম অনুরোধ করা যায়।');

        $data = $request->validate([
            'premium_plan_id' => 'required|exists:premium_plans,id',
            'payment_method' => 'required|in:bkash,nagad',
            'trx_id' => 'required|string|max:100',
        ]);

        $plan = PremiumPlan::findOrFail($data['premium_plan_id']);
        abort_unless($plan->is_active, 422, 'এই প্ল্যানটি এখন সক্রিয় নয়।');
        abort_unless(! $speaker->isPremium(), 422, 'প্রোফাইলটি ইতিমধ্যে প্রিমিয়াম।');

        $exists = $speaker->premiumRequests()->pending()
            ->where('premium_plan_id', $plan->id)->exists();
        abort_unless(! $exists, 422, 'এই প্ল্যানের একটি অনুরোধ ইতিমধ্যে অপেক্ষমাণ আছে।');

        PremiumRequest::create([
            'speaker_id' => $speaker->id,
            'premium_plan_id' => $plan->id,
            'user_id' => $request->user()->id,
            'status' => 'pending',
            'payment_method' => $data['payment_method'],
            'trx_id' => $data['trx_id'],
            'price_bdt' => $plan->price_bdt,
        ]);
        ActivityLog::record($request->user(), 'premium.requested', $speaker, [
            'plan' => $plan->name, 'trx_id' => $data['trx_id'],
        ]);

        return back()->with('status', 'প্রিমিয়াম অনুরোধ পাঠানো হয়েছে। অ্যাডমিন পেমেন্ট যাচাই করে অনুমোদন করবেন।');
    }

    /** Monthly visit + booking report — a premium benefit. */
    public function report(Request $request)
    {
        $speaker = $this->speakerFor($request->user());
        abort_unless($speaker, 404);

        $month = $request->filled('month')
            ? Carbon::parse($request->input('month'))->startOfMonth()
            : today()->startOfMonth();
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
            'approved_payments' => $bookings->flatMap->payments->where('status', 'approved')->sum('amount_bdt'),
            'is_premium' => $speaker->isPremium(),
        ];

        return view('speaker.premium.report', compact('speaker', 'stats', 'bookings'));
    }

    private function speakerFor($user): ?Speaker
    {
        if ($user->speaker) {
            return $user->speaker;
        }
        return $user->assistedSpeakers()->first();
    }
}

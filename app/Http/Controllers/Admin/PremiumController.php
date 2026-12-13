<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PremiumPlan;
use App\Models\BookingPayment;
use App\Models\PremiumRequest;
use App\Notifications\DecisionNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Premium plans + requests (admin side). Plans carry DRAFT prices
 * until Moin sets the real ones — the admin UI always says so.
 * Requests are approved only after the admin verifies the
 * bKash/Nagad TrxID by hand.
 */
class PremiumController extends Controller
{
    public function plans()
    {
        $plans = PremiumPlan::withCount('requests')->orderBy('price_bdt')->get();

        return view('admin.premium.plans', compact('plans'));
    }

    public function updatePlan(Request $request, PremiumPlan $plan)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'price_bdt' => 'required|integer|min:0',
            'duration_days' => 'required|integer|min:1|max:365',
            'is_active' => 'nullable|boolean',
            'is_draft' => 'nullable|boolean',
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['is_draft'] = $request->boolean('is_draft');
        $plan->update($data);
        ActivityLog::record($request->user(), 'premium.plan_updated', $plan, [
            'price_bdt' => $plan->price_bdt, 'is_draft' => $plan->is_draft,
        ]);

        return back()->with('status', 'প্রিমিয়াম প্ল্যান হালনাগাদ হয়েছে।');
    }

    public function storePlan(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'price_bdt' => 'required|integer|min:0',
            'duration_days' => 'required|integer|min:1|max:365',
            'is_active' => 'nullable|boolean',
            'is_draft' => 'nullable|boolean',
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['is_draft'] = $request->boolean('is_draft');
        $plan = PremiumPlan::create($data);
        ActivityLog::record($request->user(), 'premium.plan_created', $plan, [
            'price_bdt' => $plan->price_bdt, 'is_draft' => $plan->is_draft,
        ]);

        return back()->with('status', 'নতুন প্রিমিয়াম প্ল্যান তৈরি হয়েছে।');
    }

    public function destroyPlan(Request $request, PremiumPlan $plan)
    {
        // Requests reference the plan (price/duration snapshots
        // live on the request, but history must stay readable):
        // deactivate instead of deleting in that case.
        if ($plan->requests()->exists()) {
            $plan->update(['is_active' => false]);
            ActivityLog::record($request->user(), 'premium.plan_deactivated', $plan);

            return back()->with('status', 'এই প্ল্যানে অনুরোধ আছে বলে মোছা যায়নি — প্ল্যানটি নিষ্ক্রিয় করা হয়েছে, নতুন অনুরোধে আর দেখা যাবে না।');
        }
        ActivityLog::record($request->user(), 'premium.plan_deleted', $plan, ['name' => $plan->name]);
        $plan->delete();

        return back()->with('status', 'প্রিমিয়াম প্ল্যান মুছে ফেলা হয়েছে।');
    }

    public function requests(Request $request)
    {
        $status = is_string($request->input('status')) ? $request->input('status') : null;
        $requests = PremiumRequest::with(['speaker', 'plan', 'user'])
            ->when($status === 'expired', fn ($q) => $q->where('status', 'approved')
                ->whereNotNull('expires_at')->where('expires_at', '<', now()))
            ->when($status && $status !== 'expired', fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE WHEN status='pending' THEN 0 ELSE 1 END")
            ->latest('id')->paginate(15)->withQueryString();

        return view('admin.premium.requests', compact('requests', 'status'));
    }

    public function approve(Request $request, PremiumRequest $premiumRequest)
    {
        return DB::transaction(function () use ($request, $premiumRequest) {
        $premiumRequest = PremiumRequest::whereKey($premiumRequest->id)->lockForUpdate()->firstOrFail();
        if ($premiumRequest->status !== 'pending') {
            return back()->withErrors(['premium' => 'এই অনুরোধটি ইতিমধ্যে নিষ্পত্তি হয়ে গেছে — আবার অনুমোদন করা যাবে না।']);
        }
        // H5 re-check at approval: eligibility lost since purchase
        // (unpublished, basics removed, soft-deleted...) blocks
        // approval with the reason shown — no silent override.
        $missing = \App\Support\DirectoryRanking::premiumEligibilityMissing($premiumRequest->speaker);
        if ($missing !== []) {
            return back()->withErrors(['premium' =>
                'অনুমোদন আটকে আছে — প্রোফাইলের এই শর্তগুলো এখন পূরণ হচ্ছে না: '.implode(', ', $missing)
                .'। এগুলো ঠিক হলে তবেই অনুমোদন করা যাবে; নইলে অনুরোধ বাতিল করে ফেরতের ব্যবস্থা করুন।']);
        }
        if (! \App\Support\PaymentGate::configured($premiumRequest->payment_method)) {
            return back()->withErrors(['premium' =>
                'এই মাধ্যমের প্রাপক নম্বর এখনো প্রকাশ করা হয়নি — পেমেন্ট যাচাইয়ের ভিত্তি নেই বলে অনুমোদন আটকে আছে। আগে নম্বর প্রকাশ/নিশ্চিত করুন।']);
        }
        // Re-check the TrxID at approval time: the same
        // method+TrxID must not already be used by another live
        // premium request or a booking payment.
        $duplicate = PremiumRequest::whereKeyNot($premiumRequest->id)
                ->where('payment_method', $premiumRequest->payment_method)
                ->where('trx_id', $premiumRequest->trx_id)
                ->where('status', '!=', 'rejected')->exists()
            || BookingPayment::where('payment_method', $premiumRequest->payment_method)
                ->where('trx_id', $premiumRequest->trx_id)
                ->where('status', '!=', 'rejected')->exists();
        if ($duplicate) {
            return back()->withErrors(['premium' => 'এই TrxID দিয়ে আগেই আরেকটি পেমেন্ট/প্রিমিয়াম রেকর্ড আছে — অনুমোদনের আগে যাচাই করুন।']);
        }

        // Snapshot terms win over whatever the plan says today.
        // Approving a renewal extends the current expiry instead of
        // restarting (and possibly shortening) the premium period.
        $duration = $premiumRequest->duration_days ?? $premiumRequest->plan->duration_days;
        $active = $premiumRequest->speaker->activePremiumRequest();
        $startsAt = ($active && $active->id !== $premiumRequest->id && $active->expires_at?->isFuture())
            ? $active->expires_at
            : now();
        $premiumRequest->update([
            'status' => 'approved',
            'starts_at' => $startsAt,
            'expires_at' => $startsAt->copy()->addDays($duration),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        ActivityLog::record($request->user(), 'premium.approved', $premiumRequest, [
            'speaker' => $premiumRequest->speaker->name,
            'plan' => $premiumRequest->plan->name,
            'trx_id' => $premiumRequest->trx_id,
        ]);

        \App\Support\SafeNotify::send($premiumRequest->speaker->user, new DecisionNotification(
            'premium_approved', 'প্রিমিয়াম অনুমোদিত হয়েছে',
            'আপনার প্রোফাইল প্রিমিয়াম হয়েছে — মেয়াদ '.$premiumRequest->expires_at->format('d M Y').' পর্যন্ত।',
            route('speaker.premium.index'),
        ));
        return back()->with('status', 'প্রিমিয়াম অনুরোধ অনুমোদিত হয়েছে — প্রোফাইল এখন প্রিমিয়াম।');
        });
    }

    public function reject(Request $request, PremiumRequest $premiumRequest)
    {
        return DB::transaction(function () use ($request, $premiumRequest) {
        $premiumRequest = PremiumRequest::whereKey($premiumRequest->id)->lockForUpdate()->firstOrFail();
        if ($premiumRequest->status !== 'pending') {
            return back()->withErrors(['premium' => 'এই অনুরোধটি ইতিমধ্যে নিষ্পত্তি হয়ে গেছে — আবার বাতিল করা যাবে না।']);
        }

        $data = $request->validate(['admin_notes' => 'nullable|string|max:1000']);
        $premiumRequest->update([
            'status' => 'rejected',
            'admin_notes' => $data['admin_notes'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        ActivityLog::record($request->user(), 'premium.rejected', $premiumRequest, [
            'speaker' => $premiumRequest->speaker->name,
        ]);

        \App\Support\SafeNotify::send($premiumRequest->speaker->user, new DecisionNotification(
            'premium_rejected', 'প্রিমিয়াম অনুরোধ বাতিল হয়েছে',
            'TrxID যাচাই করা যায়নি বলে প্রিমিয়াম অনুরোধটি বাতিল হয়েছে। সঠিক তথ্য দিয়ে আবার অনুরোধ করুন।'
                .(! empty($data['admin_notes']) ? ' অ্যাডমিনের মন্তব্য: '.$data['admin_notes'] : ''),
            route('speaker.premium.index'),
        ));
        return back()->with('status', 'প্রিমিয়াম অনুরোধ বাতিল করা হয়েছে।');
        });
    }
}

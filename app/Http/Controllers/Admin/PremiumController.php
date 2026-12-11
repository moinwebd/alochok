<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PremiumPlan;
use App\Models\PremiumRequest;
use Illuminate\Http\Request;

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
            'name_en' => 'nullable|string|max:255',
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

    public function requests()
    {
        $requests = PremiumRequest::with(['speaker', 'plan', 'user'])
            ->latest()->paginate(15);

        return view('admin.premium.requests', compact('requests'));
    }

    public function approve(Request $request, PremiumRequest $premiumRequest)
    {
        abort_unless($premiumRequest->status === 'pending', 422, 'শুধু অপেক্ষমাণ অনুরোধ অনুমোদন করা যায়।');
        abort_unless($premiumRequest->speaker->verified, 422, 'শুধু যাচাইকৃত বক্তার প্রোফাইল প্রিমিয়াম করা যায়।');

        $premiumRequest->update([
            'status' => 'approved',
            'starts_at' => now(),
            'expires_at' => now()->addDays($premiumRequest->plan->duration_days),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        ActivityLog::record($request->user(), 'premium.approved', $premiumRequest, [
            'speaker' => $premiumRequest->speaker->name,
            'plan' => $premiumRequest->plan->name,
            'trx_id' => $premiumRequest->trx_id,
        ]);

        return back()->with('status', 'প্রিমিয়াম অনুরোধ অনুমোদিত হয়েছে — প্রোফাইল এখন প্রিমিয়াম।');
    }

    public function reject(Request $request, PremiumRequest $premiumRequest)
    {
        abort_unless($premiumRequest->status === 'pending', 422, 'শুধু অপেক্ষমাণ অনুরোধ বাতিল করা যায়।');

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

        return back()->with('status', 'প্রিমিয়াম অনুরোধ বাতিল করা হয়েছে।');
    }
}

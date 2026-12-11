<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BookingPayment;
use Illuminate\Http\Request;

/**
 * Advance-payment records (admin side). Scaffolding only — no live
 * gateway. The admin verifies the manual bKash/Nagad TrxID by hand
 * and approves, rejects, or marks the record refunded.
 */
class BookingPaymentController extends Controller
{
    public function index()
    {
        $payments = BookingPayment::with(['booking.speaker', 'booking.organiser', 'recordedBy'])
            ->latest()->paginate(15);

        return view('admin.payments.index', compact('payments'));
    }

    public function approve(Request $request, BookingPayment $payment)
    {
        abort_unless($payment->status === 'pending', 422, 'শুধু অপেক্ষমাণ পেমেন্ট অনুমোদন করা যায়।');

        $data = $request->validate([
            // Draft commission (5–10% in the plan). Recorded only.
            'commission_percent' => 'nullable|numeric|min:0|max:100',
        ]);

        $percent = $data['commission_percent'] ?? $payment->booking->commission_percent;
        $payment->update([
            'status' => 'approved',
            'commission_percent' => $percent,
            'commission_amount_bdt' => $percent !== null ? $payment->commissionFor((float) $percent) : null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        ActivityLog::record($request->user(), 'payment.approved', $payment, [
            'booking_id' => $payment->booking_id,
            'amount_bdt' => $payment->amount_bdt,
            'trx_id' => $payment->trx_id,
        ]);

        return back()->with('status', 'পেমেন্ট রেকর্ড অনুমোদিত হয়েছে।');
    }

    public function reject(Request $request, BookingPayment $payment)
    {
        abort_unless($payment->status === 'pending', 422, 'শুধু অপেক্ষমাণ পেমেন্ট বাতিল করা যায়।');

        $data = $request->validate(['admin_notes' => 'nullable|string|max:1000']);
        $payment->update([
            'status' => 'rejected',
            'admin_notes' => $data['admin_notes'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        ActivityLog::record($request->user(), 'payment.rejected', $payment);

        return back()->with('status', 'পেমেন্ট রেকর্ড বাতিল করা হয়েছে।');
    }

    public function refund(Request $request, BookingPayment $payment)
    {
        abort_unless($payment->status === 'approved', 422, 'শুধু অনুমোদিত পেমেন্ট ফেরত দেওয়া যায়।');

        $data = $request->validate(['admin_notes' => 'nullable|string|max:1000']);
        $payment->update([
            'status' => 'refunded',
            'admin_notes' => $data['admin_notes'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        ActivityLog::record($request->user(), 'payment.refunded', $payment);

        return back()->with('status', 'পেমেন্টটি ফেরত দেওয়া হয়েছে হিসেবে চিহ্নিত হয়েছে।');
    }
}

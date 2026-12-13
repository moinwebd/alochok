<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BookingPayment;
use App\Models\PremiumRequest;
use App\Notifications\DecisionNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Advance-payment records (admin side). Scaffolding only — no live
 * gateway. The admin verifies the manual bKash/Nagad TrxID by hand
 * and approves, rejects, or marks the record refunded.
 */
class BookingPaymentController extends Controller
{
    public function index(Request $request)
    {
        $status = is_string($request->input('status')) ? $request->input('status') : null;
        $payments = BookingPayment::with(['booking.speaker', 'booking.organiser', 'recordedBy'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE WHEN status='pending' THEN 0 ELSE 1 END")
            ->latest('id')->paginate(15)->withQueryString();

        return view('admin.payments.index', compact('payments', 'status'));
    }

    private function notifyOrganiser(BookingPayment $payment, string $type, string $title, string $body): void
    {
        \App\Support\SafeNotify::send($payment->booking->organiser, new DecisionNotification(
            $type, $title, $body, route('bookings.show', $payment->booking_id),
            ['booking_id' => $payment->booking_id],
        ));
    }

    public function approve(Request $request, BookingPayment $payment)
    {
        return DB::transaction(function () use ($request, $payment) {
        $payment = BookingPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
        if ($payment->status !== 'pending') {
            return back()->withErrors(['payment' => 'এই পেমেন্টটি ইতিমধ্যে নিষ্পত্তি হয়ে গেছে — আবার অনুমোদন করা যাবে না।']);
        }
        // Re-check the TrxID at approval time across both tables.
        $duplicate = BookingPayment::whereKeyNot($payment->id)
                ->where('payment_method', $payment->payment_method)
                ->where('trx_id', $payment->trx_id)
                ->where('status', '!=', 'rejected')->exists()
            || PremiumRequest::where('payment_method', $payment->payment_method)
                ->where('trx_id', $payment->trx_id)
                ->where('status', '!=', 'rejected')->exists();
        if ($duplicate) {
            return back()->withErrors(['payment' => 'এই TrxID দিয়ে আগেই আরেকটি পেমেন্ট/প্রিমিয়াম রেকর্ড আছে — অনুমোদনের আগে যাচাই করুন।']);
        }

        $data = $request->validate([
            // M6 draft commission: 0–10% until Moin finalises the
            // rate (plan draft is 5–10%). Recorded only.
            'commission_percent' => 'nullable|numeric|min:0|max:10',
        ], [
            'commission_percent.max' => 'কমিশন (খসড়া হার) সর্বোচ্চ ১০% হতে পারে — চূড়ান্ত হার ঠিক হলে এই সীমা বদলাবে।',
        ]);

        $percent = $data['commission_percent'] ?? $payment->booking->commission_percent;
        if ($percent !== null && $payment->booking->commission_percent === null) {
            $payment->booking->update(['commission_percent' => $percent]);
        }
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

        $this->notifyOrganiser($payment, 'payment_approved', 'অগ্রিম পেমেন্ট অনুমোদিত হয়েছে',
            '৳'.number_format($payment->amount_bdt).' অগ্রিমের রেকর্ড (TrxID: '.$payment->trx_id.') যাচাই করে অনুমোদন করা হয়েছে।');
        return back()->with('status', 'পেমেন্ট রেকর্ড অনুমোদিত হয়েছে।');
        });
    }

    public function reject(Request $request, BookingPayment $payment)
    {
        return DB::transaction(function () use ($request, $payment) {
        $payment = BookingPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
        if ($payment->status !== 'pending') {
            return back()->withErrors(['payment' => 'এই পেমেন্টটি ইতিমধ্যে নিষ্পত্তি হয়ে গেছে — আবার বাতিল করা যাবে না।']);
        }

        $data = $request->validate(['admin_notes' => 'nullable|string|max:1000']);
        $payment->update([
            'status' => 'rejected',
            'admin_notes' => $data['admin_notes'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        ActivityLog::record($request->user(), 'payment.rejected', $payment);

        $this->notifyOrganiser($payment, 'payment_rejected', 'অগ্রিম পেমেন্টের রেকর্ড বাতিল হয়েছে',
            'TrxID: '.$payment->trx_id.' যাচাই করা যায়নি বলে রেকর্ডটি বাতিল হয়েছে। সঠিক TrxID দিয়ে আবার জমা দিন।');
        return back()->with('status', 'পেমেন্ট রেকর্ড বাতিল করা হয়েছে।');
        });
    }

    public function refund(Request $request, BookingPayment $payment)
    {
        return DB::transaction(function () use ($request, $payment) {
            $payment = BookingPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->status !== 'approved') {
                return back()->withErrors(['payment' => 'শুধু অনুমোদিত পেমেন্ট ফেরত দেওয়া যায় — এটি ইতিমধ্যে নিষ্পত্তি হয়ে গেছে।']);
            }

            $request->merge(['refund_trx_id' => \App\Support\TrxId::normalize($request->input('refund_trx_id'))]);
            $data = $request->validate([
                'admin_notes' => 'nullable|string|max:1000',
                // M6 refund record: how much actually went back,
                // by which method, with its own TrxID. Partial
                // refunds are recorded honestly, never assumed full.
                'refund_amount_bdt' => 'nullable|integer|min:1|max:'.$payment->amount_bdt,
                'refund_method' => 'nullable|in:bkash,nagad',
                'refund_trx_id' => 'nullable|string|max:100',
            ], [
                'refund_amount_bdt.max' => 'ফেরতের পরিমাণ অগ্রিমের পরিমাণের বেশি হতে পারে না।',
            ]);
            $refundAmount = $data['refund_amount_bdt'] ?? $payment->amount_bdt;
            $payment->update([
                'status' => 'refunded',
                'refund_amount_bdt' => $refundAmount,
                'refund_method' => $data['refund_method'] ?? $payment->payment_method,
                'refund_trx_id' => $data['refund_trx_id'] ?? null,
                'refunded_at' => now(),
                'admin_notes' => $data['admin_notes'] ?? null,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
            ActivityLog::record($request->user(), 'payment.refunded', $payment, [
                'refund_amount_bdt' => $refundAmount,
                'refund_trx_id' => $payment->refund_trx_id,
            ]);

            $this->notifyOrganiser($payment, 'payment_refunded', 'অগ্রিম ফেরত দেওয়া হয়েছে',
                '৳'.number_format($refundAmount).' অগ্রিম ফেরত দেওয়া হয়েছে হিসেবে চিহ্নিত করা হয়েছে।'
                .($payment->refund_trx_id ? ' ফেরতের TrxID: '.$payment->refund_trx_id.'।' : ''));
            return back()->with('status', 'পেমেন্টটি ফেরত দেওয়া হয়েছে হিসেবে চিহ্নিত হয়েছে।');
        });
    }
}

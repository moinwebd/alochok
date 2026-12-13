<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Services\CalendarService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $status = is_string($request->input('status'))
            && in_array($request->input('status'), ['requested', 'confirmed', 'completed', 'cancelled', 'expired'], true)
            ? $request->input('status') : null;
        $bookings = Booking::with('speaker', 'organiser')
            ->when($status, fn ($q) => $q->where('status', $status))
            // Pending requests first so work never sinks to page 5.
            ->orderByRaw("CASE WHEN status='requested' THEN 0 ELSE 1 END")
            ->latest('id')->paginate(20)->withQueryString();
        return view('admin.bookings.index', compact('bookings', 'status'));
    }

    public function confirm(Request $request, Booking $booking, CalendarService $calendar)
    {
        $calendar->confirmBooking($booking, $request->user());
        return back()->with('status', 'বুকিং নিশ্চিত হয়েছে।');
    }

    public function cancel(Request $request, Booking $booking, CalendarService $calendar)
    {
        $data = $request->validate(['reason' => 'required|string|max:1000']);
        $calendar->cancelBooking($booking, $request->user(), $data['reason'] ?? null);
        return back()->with('status', 'বুকিং বাতিল হয়েছে।');
    }

    public function complete(Request $request, Booking $booking)
    {
        return DB::transaction(function () use ($request, $booking) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($booking->status !== 'confirmed') {
                return back()->withErrors(['booking' => 'এই বুকিংটি ইতিমধ্যে নিষ্পত্তি হয়ে গেছে — সম্পন্ন হিসেবে চিহ্নিত করা যাবে না।']);
            }
            if ($booking->date->copy()->startOfDay()->greaterThan(today())) {
                return back()->withErrors(['booking' => 'অনুষ্ঠানের তারিখ আসার আগে বুকিং সম্পন্ন করা যাবে না।']);
            }
            $booking->update(['status' => 'completed']);
            $booking->reminders()->whereNull('sent_at')->delete();
            ActivityLog::record($request->user(), 'booking.completed', $booking);
            return back()->with('status', 'বুকিং সম্পন্ন হিসেবে চিহ্নিত হয়েছে — আয়োজক এখন রিভিউ দিতে পারবেন।');
        });
    }

    /**
     * M6: set the per-booking commission (draft rate). 0–10% until
     * Moin finalises it; snapshotted onto advance payments at
     * approval. Visible to owner + admin only (existing rule).
     */
    public function setCommission(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'commission_percent' => 'nullable|numeric|min:0|max:10',
        ], [
            'commission_percent.max' => 'কমিশন (খসড়া হার) সর্বোচ্চ ১০% হতে পারে — চূড়ান্ত হার ঠিক হলে এই সীমা বদলাবে।',
            'commission_percent.min' => 'কমিশন ০%-এর কম হতে পারে না।',
        ]);
        $booking->update(['commission_percent' => $data['commission_percent'] ?? null]);
        ActivityLog::record($request->user(), 'booking.commission_set', $booking, [
            'commission_percent' => $booking->commission_percent,
        ]);

        return back()->with('status', 'কমিশন (খসড়া হার) সংরক্ষিত হয়েছে — অগ্রিম অনুমোদনের সময় এটি রেকর্ডে বসবে।');
    }
}

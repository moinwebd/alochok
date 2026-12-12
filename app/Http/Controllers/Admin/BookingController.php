<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Services\CalendarService;
use Illuminate\Http\Request;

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
        if ($booking->status !== 'confirmed') {
            return back()->withErrors(['booking' => 'শুধু নিশ্চিত বুকিং সম্পন্ন হিসেবে চিহ্নিত করা যায়।']);
        }
        if ($booking->date->copy()->startOfDay()->greaterThan(today())) {
            return back()->withErrors(['booking' => 'অনুষ্ঠানের তারিখ আসার আগে বুকিং সম্পন্ন করা যাবে না।']);
        }
        $booking->update(['status' => 'completed']);
        $booking->reminders()->whereNull('sent_at')->delete();
        ActivityLog::record($request->user(), 'booking.completed', $booking);
        return back()->with('status', 'বুকিং সম্পন্ন হিসেবে চিহ্নিত হয়েছে — আয়োজক এখন রিভিউ দিতে পারবেন।');
    }
}

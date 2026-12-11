<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\CalendarService;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index()
    {
        $bookings = Booking::with('speaker', 'organiser')->latest()->paginate(20);
        return view('admin.bookings.index', compact('bookings'));
    }

    public function confirm(Request $request, Booking $booking, CalendarService $calendar)
    {
        $calendar->confirmBooking($booking, $request->user());
        return back()->with('status', 'বুকিং নিশ্চিত হয়েছে।');
    }

    public function cancel(Request $request, Booking $booking, CalendarService $calendar)
    {
        $data = $request->validate(['reason' => 'nullable|string|max:1000']);
        $calendar->cancelBooking($booking, $request->user(), $data['reason'] ?? null);
        return back()->with('status', 'বুকিং বাতিল হয়েছে।');
    }

    public function complete(Request $request, Booking $booking)
    {
        abort_unless($booking->status === 'confirmed', 422);
        $booking->update(['status' => 'completed']);
        return back()->with('status', 'বুকিং সম্পন্ন হিসেবে চিহ্নিত হয়েছে — আয়োজক এখন রিভিউ দিতে পারবেন।');
    }
}

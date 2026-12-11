<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Speaker;
use App\Models\WaitlistEntry;
use App\Services\CalendarService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function store(Request $request, Speaker $speaker, CalendarService $calendar)
    {
        abort_unless($speaker->status === 'published' && $speaker->verified, 404);
        $user = $request->user();
        abort_unless($user, 403);

        $data = $request->validate([
            'date' => 'required|date',
            'event_type' => 'nullable|string|max:100',
            'district' => 'nullable|string|max:255',
            'venue' => 'nullable|string|max:255',
            'details' => 'nullable|string|max:2000',
            'contact_phone' => 'nullable|string|max:20',
            'contact_email' => 'nullable|email|max:255',
        ]);

        $booking = $calendar->requestBooking($speaker, $user, $data);

        return redirect()->route('organiser.dashboard')
            ->with('status', 'বুকিং অনুরোধ পাঠানো হয়েছে। বক্তা ৭২ ঘণ্টার মধ্যে সাড়া দেবেন।');
    }

    public function show(Request $request, Booking $booking)
    {
        $user = $request->user();
        abort_unless($user && ($booking->organiser_id === $user->id
            || $user->managesSpeaker($booking->speaker)
            || $user->isAdmin()), 403);

        return view('bookings.show', compact('booking'));
    }

    public function cancel(Request $request, Booking $booking, CalendarService $calendar)
    {
        $user = $request->user();
        abort_unless($user && ($booking->organiser_id === $user->id
            || $user->managesSpeaker($booking->speaker)
            || $user->isAdmin()), 403);

        $data = $request->validate(['reason' => 'nullable|string|max:1000']);
        $calendar->cancelBooking($booking, $user, $data['reason'] ?? null);

        return back()->with('status', 'বুকিং বাতিল হয়েছে।');
    }

    public function waitlist(Request $request, Speaker $speaker)
    {
        abort_unless($speaker->status === 'published' && $speaker->verified, 404);
        $user = $request->user();
        abort_unless($user, 403);

        $data = $request->validate(['date' => 'required|date']);
        $date = Carbon::parse($data['date'])->toDateString();

        $position = WaitlistEntry::where('speaker_id', $speaker->id)
                ->where('date', $date)->where('status', 'waiting')->count() + 1;

        WaitlistEntry::firstOrCreate(
            ['speaker_id' => $speaker->id, 'organiser_id' => $user->id, 'date' => $date, 'status' => 'waiting'],
            ['position' => $position],
        );

        return back()->with('status', 'অপেক্ষমাণ তালিকায় নাম রাখা হয়েছে। তারিখ ফাঁকা হলে জানানো হবে।');
    }

    /** Accept a waitlist offer: creates the booking request for that date. */
    public function acceptOffer(Request $request, WaitlistEntry $entry, CalendarService $calendar)
    {
        $user = $request->user();
        abort_unless($user && $entry->organiser_id === $user->id, 403);
        abort_unless($entry->status === 'offered' && $entry->offered_expires_at?->isFuture(), 410);

        $booking = $calendar->requestBooking($entry->speaker, $user, [
            'date' => $entry->date->toDateString(),
            'district' => null,
        ]);
        $entry->update(['status' => 'converted', 'booking_id' => $booking->id]);

        return redirect()->route('organiser.dashboard')
            ->with('status', 'বুকিং অনুরোধ পাঠানো হয়েছে — বক্তার নিশ্চিতকরণের অপেক্ষায়।');
    }
}

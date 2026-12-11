<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Speaker;
use App\Models\User;
use App\Services\CalendarService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SpeakerController extends Controller
{
    public function index()
    {
        $speakers = Speaker::with(['district', 'user'])->latest()->paginate(20);
        return view('admin.speakers.index', compact('speakers'));
    }

    public function show(Speaker $speaker)
    {
        $speaker->load(['applications', 'bookings.organiser', 'reviews']);
        return view('admin.speakers.show', compact('speaker'));
    }

    /** Change the speaker's category (Islamic / general / career / business). */
    public function setCategory(Request $request, Speaker $speaker)
    {
        $data = $request->validate([
            'category' => ['required', 'in:'.implode(',', array_keys(Speaker::CATEGORIES))],
        ]);
        $speaker->update(['category' => $data['category']]);
        return back()->with('status', 'ক্যাটাগরি হালনাগাদ হয়েছে।');
    }

    public function unpublish(Speaker $speaker)
    {
        $speaker->update(['status' => 'draft', 'verified' => false]);
        return back()->with('status', 'প্রোফাইলটি প্রকাশ থেকে সরানো হয়েছে।');
    }

    /** Assign / change the speaker's assistant (by email). */
    public function setAssistant(Request $request, Speaker $speaker)
    {
        $data = $request->validate(['email' => 'nullable|email|max:255']);
        $assistant = $data['email'] ? User::where('email', $data['email'])->first() : null;
        if ($data['email'] && ! $assistant) {
            return back()->withErrors(['email' => 'এই ইমেইলে কোনো অ্যাকাউন্ট পাওয়া যায়নি।']);
        }
        $speaker->update(['assistant_user_id' => $assistant?->id]);
        return back()->with('status', 'সহকারী হালনাগাদ হয়েছে।');
    }

    /** Admin books a date on the speaker's behalf (import / phone booking). */
    public function bookOnBehalf(Request $request, Speaker $speaker, CalendarService $calendar)
    {
        $data = $request->validate([
            'organiser_email' => 'required|email',
            'date' => 'required|date',
            'district' => 'nullable|string|max:255',
            'event_type' => 'nullable|string|max:100',
            'details' => 'nullable|string|max:2000',
        ]);
        $organiser = User::firstOrCreate(
            ['email' => $data['organiser_email']],
            ['name' => $data['organiser_email'], 'password' => bcrypt(str()->random(16)), 'role' => 'organiser'],
        );
        $booking = $calendar->requestBooking($speaker, $organiser, [
            'date' => $data['date'], 'district' => $data['district'] ?? null,
            'event_type' => $data['event_type'] ?? null, 'details' => $data['details'] ?? null,
        ], byAdmin: true);
        $calendar->confirmBooking($booking, $request->user());
        return back()->with('status', 'বুকিং বসানো ও নিশ্চিত করা হয়েছে।');
    }

    public function importDates(Request $request, Speaker $speaker, CalendarService $calendar)
    {
        $data = $request->validate([
            'dates' => 'required|string|max:10000',
            'district' => 'nullable|string|max:255',
        ]);
        $dates = array_values(array_filter(array_map('trim', preg_split('/[\n,]+/', $data['dates']))));
        $count = $calendar->importBookedDates($speaker, $dates, $data['district'] ?? null, $request->user());
        return back()->with('status', $count.'টি বুকড তারিখ তোলা হয়েছে।');
    }
}

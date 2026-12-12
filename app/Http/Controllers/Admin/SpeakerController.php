<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Speaker;
use App\Models\ActivityLog;
use App\Models\User;
use App\Models\VerificationApplication;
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
        $speaker->load(['applications', 'bookings.organiser', 'reviews', 'user', 'assistant', 'prospect', 'district']);
        return view('admin.speakers.show', compact('speaker'));
    }

    /**
     * Link the owner's speaker account to a draft profile (e.g. one
     * created from a prospect) and open its verification application,
     * so the draft can actually reach the verification centre.
     */
    public function linkOwner(Request $request, Speaker $speaker)
    {
        $data = $request->validate(['owner_email' => 'required|email|max:255']);
        $owner = User::where('email', $data['owner_email'])->first();
        if (! $owner) {
            return back()->withErrors(['owner_email' => 'এই ইমেইলে কোনো অ্যাকাউন্ট পাওয়া যায়নি — বক্তাকে আগে বক্তা হিসেবে নিবন্ধন করতে বলুন।']);
        }
        if (! $owner->isSpeaker()) {
            return back()->withErrors(['owner_email' => 'এই অ্যাকাউন্টটি বক্তা অ্যাকাউন্ট নয়।']);
        }
        $existing = $owner->speaker()->first();
        if ($existing && $existing->id !== $speaker->id) {
            return back()->withErrors(['owner_email' => 'এই অ্যাকাউন্টের ইতিমধ্যে আরেকটি বক্তা প্রোফাইল আছে।']);
        }
        if ($speaker->user_id && $speaker->user_id !== $owner->id) {
            return back()->withErrors(['owner_email' => 'এই প্রোফাইলের মালিক ইতিমধ্যে অন্য অ্যাকাউন্ট।']);
        }

        $speaker->update(['user_id' => $owner->id]);
        $application = null;
        if (! $speaker->verified && ! $speaker->applications()->where('status', 'pending')->exists()) {
            $application = VerificationApplication::create([
                'speaker_id' => $speaker->id,
                'user_id' => $owner->id,
                'status' => 'pending',
            ]);
        }
        ActivityLog::record($request->user(), 'speaker.owner_linked', $speaker, ['owner_id' => $owner->id]);

        return back()->with('status', $application
            ? 'মালিক যুক্ত হয়েছে এবং যাচাই আবেদন তৈরি হয়েছে — যাচাই কেন্দ্র থেকে ৪ ধাপ শেষ করুন।'
            : 'মালিক যুক্ত হয়েছে।');
    }

    /** Change the speaker's category (Islamic / general / career / business). */
    public function setCategory(Request $request, Speaker $speaker)
    {
        $data = $request->validate([
            'category' => ['required', 'in:'.implode(',', array_keys(Speaker::CATEGORIES))],
        ]);
        // Topics from the old category do not exist in the new one;
        // keep only those that still apply so nothing invisible lingers.
        $valid = array_keys(Speaker::topicsForCategory($data['category']));
        $topics = array_values(array_intersect($speaker->topics ?? [], $valid));
        $speaker->update(['category' => $data['category'], 'topics' => $topics]);
        ActivityLog::record($request->user(), 'speaker.category', $speaker, ['category' => $data['category']]);
        return back()->with('status', 'ক্যাটাগরি হালনাগাদ হয়েছে। পুরোনো ক্যাটাগরির বিষয় সরিয়ে দেওয়া হয়েছে — বক্তা প্রোফাইল থেকে নতুন বিষয় বাছতে পারবেন।');
    }

    public function unpublish(Request $request, Speaker $speaker)
    {
        // Unpublishing hides the profile; it does not erase the
        // verification the speaker already passed.
        $speaker->update(['status' => 'draft']);
        if ($speaker->prospect?->status === 'verified') {
            $speaker->prospect->update(['status' => 'verification_in_progress']);
        }
        ActivityLog::record($request->user(), 'speaker.unpublished', $speaker);
        return back()->with('status', 'প্রোফাইলটি প্রকাশ থেকে সরানো হয়েছে। যাচাইয়ের তথ্য সংরক্ষিত আছে — আবার প্রকাশ করা যাবে।');
    }

    public function republish(Request $request, Speaker $speaker)
    {
        if (! $speaker->verified) {
            return back()->withErrors(['republish' => 'যাচাই সম্পন্ন হয়নি — আগে যাচাই কেন্দ্র থেকে অনুমোদন করুন।']);
        }
        $speaker->update(['status' => 'published']);
        $speaker->prospect?->update(['status' => 'verified', 'rejection_reason' => null]);
        ActivityLog::record($request->user(), 'speaker.republished', $speaker);
        return back()->with('status', 'প্রোফাইলটি আবার প্রকাশ করা হয়েছে।');
    }

    /** Assign / change the speaker's assistant (by email). */
    public function setAssistant(Request $request, Speaker $speaker)
    {
        $data = $request->validate(['email' => 'nullable|email|max:255']);
        $assistant = $data['email'] ? User::where('email', $data['email'])->first() : null;
        if ($data['email'] && ! $assistant) {
            return back()->withErrors(['email' => 'এই ইমেইলে কোনো অ্যাকাউন্ট পাওয়া যায়নি।']);
        }
        if ($assistant && $assistant->id === $speaker->user_id) {
            return back()->withErrors(['email' => 'বক্তা নিজেই নিজের সহকারী হতে পারেন না।']);
        }
        if ($assistant && $assistant->isAdmin()) {
            return back()->withErrors(['email' => 'অ্যাডমিন অ্যাকাউন্ট সহকারী করা যায় না।']);
        }
        $speaker->update(['assistant_user_id' => $assistant?->id]);
        ActivityLog::record($request->user(), 'speaker.assistant', $speaker, ['assistant_id' => $assistant?->id]);
        return back()->with('status', 'সহকারী হালনাগাদ হয়েছে।');
    }

    /** Admin books a date on the speaker's behalf (import / phone booking). */
    public function bookOnBehalf(Request $request, Speaker $speaker, CalendarService $calendar)
    {
        if (! $speaker->verified || $speaker->status !== 'published') {
            return back()->withErrors(['book' => 'শুধু যাচাইকৃত ও প্রকাশিত বক্তার হয়ে বুকিং বসানো যায়।']);
        }
        $data = $request->validate([
            'organiser_email' => 'required|email',
            'date' => 'required|date',
            'district' => 'nullable|string|max:255',
            'event_type' => 'nullable|string|max:100',
            'details' => 'nullable|string|max:2000',
        ]);
        $organiser = User::where('email', $data['organiser_email'])->first();
        $created = false;
        if (! $organiser) {
            $organiser = User::create([
                'name' => $data['organiser_email'], 'email' => $data['organiser_email'],
                'password' => bcrypt(str()->random(16)), 'role' => 'organiser',
            ]);
            $created = true;
        }
        if ($organiser->managesSpeaker($speaker)) {
            return back()->withErrors(['organiser_email' => 'বক্তা বা তাঁর সহকারী নিজের প্রোফাইলে বুকিং করতে পারেন না।']);
        }
        $booking = $calendar->requestBooking($speaker, $organiser, [
            'date' => $data['date'], 'district' => $data['district'] ?? null,
            'event_type' => $data['event_type'] ?? null, 'details' => $data['details'] ?? null,
        ], byAdmin: true);
        $calendar->confirmBooking($booking, $request->user());
        return back()->with('status', 'বুকিং বসানো ও নিশ্চিত করা হয়েছে।'.($created ? ' আয়োজকের নতুন অ্যাকাউন্ট তৈরি হয়েছে — তাঁকে "পাসওয়ার্ড ভুলে গেছেন" দিয়ে পাসওয়ার্ড বসাতে বলুন।' : ''));
    }

    public function importDates(Request $request, Speaker $speaker, CalendarService $calendar)
    {
        $data = $request->validate([
            'dates' => 'required|string|max:10000',
            'district' => 'nullable|string|max:255',
        ]);
        $dates = array_values(array_filter(array_map('trim', preg_split('/[\n,]+/', $data['dates']))));
        $report = $calendar->importBookedDatesWithReport($speaker, $dates, $data['district'] ?? null, $request->user());
        return back()->with('status', $report['imported'].'টি বুকড তারিখ তোলা হয়েছে।'
            .($report['skipped'] ? ' '.$report['skipped'].'টি বাদ গেছে (ভুল/দ্বৈত/২৪ মাসের বাইরে/সংঘর্ষ)।' : ''));
    }
}

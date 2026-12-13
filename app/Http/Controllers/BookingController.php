<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\ScheduleSlot;
use App\Models\Speaker;
use App\Models\WaitlistEntry;
use App\Services\CalendarService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function store(Request $request, Speaker $speaker, CalendarService $calendar)
    {
        abort_unless($speaker->status === 'published' && $speaker->verified, 404);
        $user = $request->user();
        abort_unless($user, 403);
        // Nobody books (or reviews) their own profile.
        abort_if($user->managesSpeaker($speaker), 403, 'নিজের প্রোফাইলে বুকিং করা যায় না।');
        // Email is the booking contact identity (audit H6).
        if (! $user->isAdmin() && ! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')
                ->with('status', 'বুকিং অনুরোধ পাঠানোর আগে আপনার ইমেইল যাচাই করুন — যাচাই লিংক আপনার ইমেইলে পাঠানো হয়েছে।');
        }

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

        $booking->load(['speaker', 'organiser', 'payments', 'review', 'chatThread']);

        return view('bookings.show', compact('booking'));
    }

    public function cancel(Request $request, Booking $booking, CalendarService $calendar)
    {
        $user = $request->user();
        abort_unless($user && ($booking->organiser_id === $user->id
            || $user->managesSpeaker($booking->speaker)
            || $user->isAdmin()), 403);

        $data = $request->validate(['reason' => 'required|string|max:1000']);
        $calendar->cancelBooking($booking, $user, $data['reason'] ?? null);

        // The canceller does not need a "booking cancelled"
        // notification about their own action. CalendarService
        // notifies both sides unconditionally, so drop the copy
        // addressed to the actor (the other side keeps theirs).
        $user->unreadNotifications()->get()
            ->filter(fn ($n) => ($n->data['type'] ?? null) === 'booking_cancelled'
                && (int) ($n->data['booking_id'] ?? 0) === $booking->id)
            ->each(fn ($n) => $n->delete());

        return back()->with('status', 'বুকিং বাতিল হয়েছে।');
    }

    public function waitlist(Request $request, Speaker $speaker, CalendarService $calendar)
    {
        abort_unless($speaker->status === 'published' && $speaker->verified, 404);
        $user = $request->user();
        abort_unless($user, 403);
        abort_if($user->managesSpeaker($speaker), 403, 'নিজের প্রোফাইলের অপেক্ষমাণ তালিকায় নাম রাখা যায় না।');

        $data = $request->validate(['date' => 'required|date']);
        $date = Carbon::parse($data['date'])->startOfDay();

        if (! $calendar->dateIsBookable($date)) {
            throw ValidationException::withMessages([
                'date' => 'এই তারিখে অপেক্ষমাণ তালিকায় নাম রাখা যাবে না — শুধু আজ থেকে আগামী ২৪ মাসের মধ্যে।',
            ]);
        }

        return DB::transaction(function () use ($speaker, $user, $date) {
        $existing = WaitlistEntry::where('speaker_id', $speaker->id)
            ->where('organiser_id', $user->id)
            ->whereDate('date', $date->toDateString())
            ->whereIn('status', ['waiting', 'offered'])
            ->first();
        if ($existing) {
            return back()->with('status', 'আপনার নাম ইতিমধ্যে এই তারিখের অপেক্ষমাণ তালিকায় আছে।');
        }

        // The waitlist is only for dates that are actually full
        // (M5: capacity reached, blocked, or imported-booked).
        $slot = ScheduleSlot::where('speaker_id', $speaker->id)
            ->whereDate('date', $date->toDateString())->lockForUpdate()->first();
        $taken = ! $speaker->isFreeOn($date);
        if (! $taken) {
            throw ValidationException::withMessages([
                'date' => 'এই তারিখটি ফাঁকা আছে — অপেক্ষমাণ তালিকার বদলে সরাসরি বুকিং অনুরোধ পাঠান।',
            ]);
        }

        $position = (int) WaitlistEntry::where('speaker_id', $speaker->id)
                ->whereDate('date', $date->toDateString())
                ->whereIn('status', ['waiting', 'offered'])->max('position') + 1;

        WaitlistEntry::create([
            'speaker_id' => $speaker->id,
            'organiser_id' => $user->id,
            'date' => $date->toDateString(),
            'status' => 'waiting',
            'position' => $position,
        ]);

        return back()->with('status', 'অপেক্ষমাণ তালিকায় নাম রাখা হয়েছে। তারিখ ফাঁকা হলে জানানো হবে।');
        });
    }

    /** Leave the waitlist; an offered date passes to the next organiser. */
    public function leaveWaitlist(Request $request, WaitlistEntry $entry, CalendarService $calendar)
    {
        $user = $request->user();
        abort_unless($user && $entry->organiser_id === $user->id, 403);
        if (! $user->isAdmin() && ! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')
                ->with('status', 'বুকিং অনুরোধ পাঠানোর আগে আপনার ইমেইল যাচাই করুন — যাচাই লিংক আপনার ইমেইলে পাঠানো হয়েছে।');
        }
        if (! in_array($entry->status, ['waiting', 'offered'], true)) {
            return redirect()->route('organiser.dashboard')
                ->withErrors(['waitlist' => 'এই অপেক্ষমাণ তালিকার এন্ট্রিটি আর সক্রিয় নেই।']);
        }

        $wasOffered = DB::transaction(function () use ($entry) {
            $entry = WaitlistEntry::whereKey($entry->id)->lockForUpdate()->firstOrFail();
            if (! in_array($entry->status, ['waiting', 'offered'], true)) {
                return null; // already processed (H3)
            }
            $wasOffered = $entry->status === 'offered';
            $entry->update(['status' => 'cancelled', 'offered_expires_at' => null]);
            if ($wasOffered) {
                ScheduleSlot::where('speaker_id', $entry->speaker_id)
                    ->whereDate('date', $entry->date->toDateString())
                    ->where('note', 'waitlist_offer:'.$entry->id)
                    ->whereNull('booking_id')
                    ->update(['status' => 'free', 'district' => null, 'note' => null]);
            }
            return $wasOffered;
        });
        if ($wasOffered === null) {
            return redirect()->route('organiser.dashboard')
                ->withErrors(['waitlist' => 'এই অপেক্ষমাণ তালিকার এন্ট্রিটি ইতিমধ্যে নিষ্পত্তি হয়ে গেছে।']);
        }
        if ($wasOffered) {
            $calendar->offerToNextWaitlisted($entry->speaker, $entry->date);
        }

        return back()->with('status', 'অপেক্ষমাণ তালিকা থেকে নাম তোলা হয়েছে।');
    }

    /** Accept a waitlist offer: creates the booking request for that date. */
    public function acceptOffer(Request $request, WaitlistEntry $entry, CalendarService $calendar)
    {
        $user = $request->user();
        abort_unless($user && $entry->organiser_id === $user->id, 403);
        // Expired (or already taken) offer: a friendly Bengali
        // explanation on the dashboard, not a raw 410 page.
        if ($entry->status !== 'offered' || ! $entry->offered_expires_at?->isFuture()) {
            return redirect()->route('organiser.dashboard')
                ->withErrors(['waitlist' => 'দুঃখিত, এই তারিখের সুযোগটির মেয়াদ শেষ হয়ে গেছে — তারিখটি আর আপনার জন্য ধরে রাখা নেই। চাইলে আবার অপেক্ষমাণ তালিকায় নাম রাখুন বা অন্য তারিখে বুকিং অনুরোধ পাঠান।']);
        }

        try {
            DB::transaction(function () use ($entry, $user, $calendar) {
                $entry = WaitlistEntry::whereKey($entry->id)->lockForUpdate()->firstOrFail();
                if ($entry->status !== 'offered' || ! $entry->offered_expires_at?->isFuture()) {
                    throw ValidationException::withMessages([
                        'waitlist' => 'দুঃখিত, এই তারিখের সুযোগটি ইতিমধ্যে নিষ্পত্তি হয়ে গেছে বা মেয়াদ শেষ।',
                    ]);
                }
                $booking = $calendar->requestBooking($entry->speaker, $user, [
                    'date' => $entry->date->toDateString(),
                    'district' => null,
                ], waitlistOffer: $entry);
                $entry->update(['status' => 'converted', 'booking_id' => $booking->id]);
            });
        } catch (ValidationException $e) {
            return redirect()->route('organiser.dashboard')->withErrors($e->errors());
        }

        return redirect()->route('organiser.dashboard')
            ->with('status', 'বুকিং অনুরোধ পাঠানো হয়েছে — বক্তার নিশ্চিতকরণের অপেক্ষায়।');
    }
}

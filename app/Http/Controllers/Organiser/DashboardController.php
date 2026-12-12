<?php

namespace App\Http\Controllers\Organiser;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Question;
use App\Models\WaitlistEntry;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard')
                ->with('status', 'এটি আয়োজকদের এলাকা — আপনি অ্যাডমিন ড্যাশবোর্ডে আছেন।');
        }

        // Speaker/assistant accounts normally live in the speaker
        // area, but if they have organiser activity of their own
        // (bookings, waitlist, questions asked) they may see it here.
        if (($user->isSpeaker() || $user->isAssistant())
            && ! Booking::where('organiser_id', $user->id)->exists()
            && ! WaitlistEntry::where('organiser_id', $user->id)->exists()
            && ! Question::where('asker_id', $user->id)->exists()) {
            return redirect()->route('speaker.dashboard')
                ->with('status', 'এটি আয়োজকদের এলাকা — আপনার বক্তা ড্যাশবোর্ড এখানে।');
        }

        $bookings = Booking::where('organiser_id', $user->id)
            ->with(['speaker', 'review', 'payments'])->orderByDesc('created_at')->paginate(15);
        $waitlist = WaitlistEntry::where('organiser_id', $user->id)
            ->whereIn('status', ['waiting', 'offered'])
            ->with('speaker')->orderBy('date')->get();
        // Paginated (own page parameter, so it never collides with
        // the bookings list) with a visible total — no silent cap.
        $questions = Question::where('asker_id', $user->id)
            ->with('speaker')->latest('id')
            ->paginate(10, ['*'], 'questions_page');

        return view('organiser.dashboard', compact('bookings', 'waitlist', 'questions'));
    }
}

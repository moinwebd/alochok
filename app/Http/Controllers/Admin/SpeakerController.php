<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Speaker;
use App\Models\ActivityLog;
use App\Models\User;
use App\Models\VerificationApplication;
use App\Services\CalendarService;
use App\Services\VerificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SpeakerController extends Controller
{
    public function index(Request $request)
    {
        $q = is_string($request->input('q')) ? trim($request->input('q')) : null;
        $reverify = $request->input('reverify') === 'due';
        // Soft-deleted profiles live behind their own tab so the
        // admin can review and restore them; they never mix into
        // the normal list.
        $deleted = $request->input('deleted') === '1';
        $deletedCount = Speaker::onlyTrashed()->count();
        // Post-verification identity edits awaiting a look (H4).
        $reReview = $request->input('re_review') === '1';
        $reReviewCount = Speaker::where('needs_re_review', true)->count();
        $speakers = Speaker::with(['district', 'user'])
            ->when($deleted, fn ($query) => $query->onlyTrashed())
            ->when($q, fn ($query) => $query->where(fn ($w) => $w
                ->whereRaw("name like ? escape '\\'", ['%'.addcslashes($q, '%_\\').'%'])))
            // Full re-verification-due list behind the dashboard
            // summary: published + verified + due date passed.
            ->when($reverify && ! $deleted, fn ($query) => $query
                ->where('verified', true)->where('status', 'published')
                ->whereNotNull('reverify_due_at')->where('reverify_due_at', '<=', now())
                ->orderBy('reverify_due_at'))
            ->when($reReview && ! $deleted, fn ($query) => $query
                ->where('needs_re_review', true)->orderBy('re_review_requested_at'))
            ->when(! $reverify || $deleted, fn ($query) => $query->latest())
            ->paginate(20)->withQueryString();
        return view('admin.speakers.index', compact('speakers', 'q', 'reverify', 'deleted', 'deletedCount', 'reReview', 'reReviewCount'));
    }

    /**
     * Soft-delete a speaker profile. The profile vanishes from
     * the directory, home, search, premium strip, sitemap and its
     * public URL (404), and can no longer receive bookings,
     * questions or reviews — route binding excludes trashed
     * models. Bookings/reviews/chat history stay readable, and
     * restore() brings the profile back exactly as it was.
     * There is deliberately NO permanent hard delete.
     */
    public function destroy(Request $request, Speaker $speaker, \App\Services\SpeakerDeletionService $deletion)
    {
        // M4: live obligations are settled/notified, never orphaned.
        $summary = $deletion->delete($speaker, $request->user());

        return redirect()->route('admin.speakers.index')
            ->with('status', '“'.$speaker->name.'” প্রোফাইলটি মুছে ফেলা হয়েছে — এখন আর কোথাও দেখা যাবে না। '
                .'ভবিষ্যৎ অপেক্ষমাণ অনুরোধ বাতিল: '.$summary['cancelled_pending'].'টি (আয়োজকদের জানানো হয়েছে); '
                .'নিশ্চিত বুকিং পতাকাঙ্কিত: '.$summary['confirmed_flagged'].'টি (বাতিল করা হয়নি — আয়োজক ও অ্যাডমিনকে জানানো হয়েছে); '
                .'অপেক্ষমাণ তালিকা প্রত্যাহার: '.$summary['waitlist_withdrawn'].'টি। '
                .'বুকিং/রিভিউয়ের ইতিহাস সংরক্ষিত আছে; “মুছে ফেলা” তালিকা থেকে ফেরত আনা যাবে।');
    }

    /** Restore a soft-deleted profile to its previous state. */
    public function restore(Request $request, Speaker $speaker, \App\Services\SpeakerDeletionService $deletion)
    {
        if (! $speaker->trashed()) {
            return back()->withErrors(['restore' => 'এই প্রোফাইলটি মুছে ফেলা হয়নি — ফেরত আনার কিছু নেই।']);
        }
        // The owner may have been linked to a different profile
        // while this one was deleted; one account, one profile.
        if ($speaker->user_id
            && Speaker::where('user_id', $speaker->user_id)->whereKeyNot($speaker->id)->exists()) {
            return back()->withErrors(['restore' => 'মালিক অ্যাকাউন্টের ইতিমধ্যে আরেকটি সক্রিয় প্রোফাইল আছে — আগে সেটির ব্যবস্থা করুন, তারপর এটি ফেরত আনুন।']);
        }
        $result = $deletion->restore($speaker, $request->user());

        return back()->with('status', '“'.$speaker->name.'” প্রোফাইলটি ফেরত আনা হয়েছে। '
            .($result['premium_extended_days'] > 0
                ? 'মুছে থাকার সময়ের জন্য প্রিমিয়ামের মেয়াদ বাড়িয়ে দেওয়া হয়েছে। '
                : '')
            .'বাতিল হয়ে যাওয়া অপেক্ষমাণ অনুরোধ/তালিকা ফেরত আসবে না — সেগুলো বাতিলই থাকবে।');
    }

    public function show(Speaker $speaker)
    {
        $speaker->load(['applications', 'bookings.organiser', 'reviews.organiser', 'user', 'assistant', 'prospect', 'district']);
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
        // Email is the identity link (audit H6): never attach a
        // profile to an account whose email is unverified — it may
        // be someone else's address registered by a stranger.
        if (! $owner->hasVerifiedEmail()) {
            return back()->withErrors(['owner_email' => 'এই অ্যাকাউন্টের ইমেইল এখনো যাচাই করা হয়নি — বক্তাকে আগে ইমেইল যাচাই করতে বলুন, তারপর মালিক যুক্ত করুন।']);
        }
        $existing = $owner->speaker()->first();
        if ($existing && $existing->id !== $speaker->id) {
            return back()->withErrors(['owner_email' => 'এই অ্যাকাউন্টের ইতিমধ্যে আরেকটি বক্তা প্রোফাইল আছে।']);
        }
        $deletedProfile = Speaker::onlyTrashed()->where('user_id', $owner->id)
            ->whereKeyNot($speaker->id)->first();
        if ($deletedProfile) {
            return back()->withErrors(['owner_email' => 'এই অ্যাকাউন্টের একটি মুছে ফেলা প্রোফাইল আছে — নতুন প্রোফাইল যুক্ত করার আগে “মুছে ফেলা” তালিকা থেকে সেটি ফেরত আনুন বা সিদ্ধান্ত নিন।']);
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
                'duplicate_warning' => VerificationService::duplicateWarningFor($speaker),
            ]);
        }
        ActivityLog::record($request->user(), 'speaker.owner_linked', $speaker, ['owner_id' => $owner->id]);

        return back()->with('status', $application
            ? 'মালিক যুক্ত হয়েছে এবং যাচাই আবেদন তৈরি হয়েছে — যাচাই কেন্দ্র থেকে ৪ ধাপ শেষ করুন।'
            : 'মালিক যুক্ত হয়েছে।');
    }

    /**
     * Start the yearly re-verification for a verified speaker.
     * The profile stays verified/published throughout; see
     * VerificationService for the approve/reject semantics.
     */
    public function startReverification(Request $request, Speaker $speaker, VerificationService $service)
    {
        try {
            $application = $service->startReverification($speaker, $request->user());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('admin.verification.show', $application)
            ->with('status', 'পুনঃযাচাই শুরু হয়েছে — প্রোফাইল প্রকাশিতই থাকবে। ৪ ধাপ শেষ করে অনুমোদন করুন।');
    }

    /**
     * Clear the re-review flag after checking a post-verification
     * identity edit (audit H4). The verified badge never went down;
     * this only records that the admin has seen the change. For a
     * full re-check, start re-verification instead.
     */
    public function clearReReview(Request $request, Speaker $speaker)
    {
        if (! $speaker->needs_re_review) {
            return back()->withErrors(['re_review' => 'এই প্রোফাইলে আবার দেখার পতাকা নেই।']);
        }
        $fields = $speaker->re_review_fields;
        $speaker->clearReReview();
        ActivityLog::record($request->user(), 'speaker.re_review_cleared', $speaker, [
            'fields' => $fields,
        ]);

        return back()->with('status', 'আবার দেখার পতাকা সরানো হয়েছে — বদলানো তথ্য দেখা হয়েছে বলে ধরা হলো।');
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
        $speaker->forceFill(['status' => 'draft'])->save();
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
        $speaker->forceFill(['status' => 'published'])->save();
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
        if ($assistant && ! $assistant->hasVerifiedEmail()) {
            return back()->withErrors(['email' => 'এই অ্যাকাউন্টের ইমেইল এখনো যাচাই করা হয়নি — সহকারীকে আগে ইমেইল যাচাই করতে বলুন, তারপর সহকারী নির্ধারণ করুন।']);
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
        // An existing unverified account may be a squatted email:
        // booking contact/meeting details must not go to it (H6).
        // A brand-new account is created below and proves the
        // email through the password-reset flow instead.
        if ($organiser && ! $organiser->hasVerifiedEmail()) {
            return back()->withErrors(['organiser_email' => 'এই ইমেইলের অ্যাকাউন্টটি এখনো যাচাই করা হয়নি — আয়োজককে আগে ইমেইল যাচাই করতে বলুন।'])->withInput();
        }
        if ($organiser?->managesSpeaker($speaker)) {
            return back()->withErrors(['organiser_email' => 'বক্তা বা তাঁর সহকারী নিজের প্রোফাইলে বুকিং করতে পারেন না।'])->withInput();
        }

        // Check the day BEFORE creating anything: a conflict must
        // not leave an orphan organiser account behind.
        $date = Carbon::parse($data['date'])->startOfDay();
        if (! $calendar->dateIsBookable($date)) {
            return back()->withErrors(['date' => 'এই তারিখে বুকিং করা যাবে না — শুধু আজ থেকে আগামী ২৪ মাসের মধ্যে।'])->withInput();
        }
        if (! $speaker->isFreeOn($date)) {
            return back()->withErrors(['date' => 'এই তারিখটি ইতিমধ্যে বুকড / অনুরোধ ঝুলে আছে।'])->withInput();
        }

        $created = false;
        try {
            // One transaction: if request/confirm fails for any
            // reason, the organiser account and the requested
            // booking roll back with it — no slot held hostage.
            DB::transaction(function () use ($request, $speaker, $calendar, $data, &$organiser, &$created) {
                if (! $organiser) {
                    $organiser = User::create([
                        'name' => $data['organiser_email'], 'email' => $data['organiser_email'],
                        'password' => bcrypt(str()->random(16)), 'role' => 'organiser',
                    ]);
                    $created = true;
                }
                $booking = $calendar->requestBooking($speaker, $organiser, [
                    'date' => $data['date'], 'district' => $data['district'] ?? null,
                    'event_type' => $data['event_type'] ?? null, 'details' => $data['details'] ?? null,
                ], byAdmin: true);
                $calendar->confirmBooking($booking, $request->user());
            });
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }
        return back()->with('status', 'বুকিং বসানো ও নিশ্চিত করা হয়েছে।'.($created ? ' আয়োজকের নতুন অ্যাকাউন্ট তৈরি হয়েছে — তাঁকে "পাসওয়ার্ড ভুলে গেছেন" দিয়ে পাসওয়ার্ড বসাতে বলুন।' : ''));
    }

    public function importDates(Request $request, Speaker $speaker, CalendarService $calendar)
    {
        if (! $speaker->verified || $speaker->status !== 'published') {
            return back()->withErrors(['import' => 'শুধু যাচাইকৃত ও প্রকাশিত বক্তার শিডিউলে বুকড তারিখ তোলা যায় — আগে যাচাই শেষ করে প্রোফাইল প্রকাশ করুন।'])->withInput();
        }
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

<?php

namespace App\Http\Controllers\Speaker;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Speaker\Concerns\ResolvesSpeakerProfile;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\ChatMessage;
use App\Models\District;
use App\Models\Speaker;
use App\Models\User;
use App\Models\VerificationApplication;
use App\Notifications\DecisionNotification;
use App\Services\CalendarService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Support\DirectoryRanking;
use App\Support\ImageUpload;

class DashboardController extends Controller
{
    use ResolvesSpeakerProfile;

    /**
     * Speaker dashboard: a clean overview — summary, profile
     * completion, recent activity and Q&A. The booking calendar,
     * requests, upcoming bookings and waitlist live on their own
     * page (speaker.calendar) so neither page is crowded.
     */
    public function index(Request $request)
    {
        if ($redirect = $this->wrongAreaRedirect($request)) {
            return $redirect;
        }

        [$user, $managedSpeakers, $speaker, $application] = $this->resolveDashboardSpeaker($request);

        if (! $speaker || ! $speaker->verified) {
            return $this->getStarted($user, $speaker, $application, $managedSpeakers);
        }

        $pendingQuestionsQuery = $speaker->questions()->with('asker')
            ->where('status', 'pending')->oldest()->oldest('id');
        $pendingQuestionsTotal = (clone $pendingQuestionsQuery)->count();
        $pendingQuestions = $pendingQuestionsQuery->take(50)->get();
        $answeredQuestionsQuery = $speaker->questions()->with('asker')
            ->where('status', 'answered')->latest();
        $answeredQuestionsTotal = (clone $answeredQuestionsQuery)->count();
        $answeredQuestions = $answeredQuestionsQuery->take(25)->get();
        $publishedQuestionsTotal = $speaker->publishedQuestions()->count();
        $publishedQuestions = $speaker->publishedQuestions()->latest()->take(25)->get();

        $summary = $this->dashboardSummary($speaker);
        $completion = $speaker->profileCompletion();
        $activities = $this->recentActivity($user, $speaker);
        $premiumBasicsMissing = $speaker->isPremium()
            ? DirectoryRanking::premiumBasicsMissing($speaker)
            : [];
        $reverificationPending = $speaker->applications()
            ->where('is_reverification', true)->where('status', 'pending')->exists();
        $reverifyDue = $speaker->reverify_due_at !== null
            && $speaker->reverify_due_at->lessThanOrEqualTo(now());

        return view('speaker.dashboard', compact('user', 'speaker', 'application', 'pendingQuestions', 'pendingQuestionsTotal', 'answeredQuestions', 'answeredQuestionsTotal', 'publishedQuestions', 'publishedQuestionsTotal', 'managedSpeakers', 'summary', 'completion', 'activities', 'premiumBasicsMissing', 'reverificationPending', 'reverifyDue'));
    }

    /**
     * Booking calendar page: interactive month calendar,
     * block/unblock form, booking requests, upcoming confirmed
     * bookings, waitlist and imported booked dates.
     */
    public function calendar(Request $request)
    {
        // AJAX month navigation asks for the calendar partial only
        // (X-Calendar-Fragment header from app.js). Same access
        // rules as the page; a fragment that cannot be served
        // answers 403 JSON so the browser falls back to the plain
        // link, which shows the proper redirect + message.
        $fragment = $request->header('X-Calendar-Fragment') !== null
            || $request->input('fragment') === 'calendar';

        if ($redirect = $this->wrongAreaRedirect($request)) {
            return $fragment
                ? response()->json(['message' => 'এই ক্যালেন্ডার আপনার অ্যাকাউন্টের জন্য নয়।'], 403)
                : $redirect;
        }

        [$user, $managedSpeakers, $speaker, $application] = $this->resolveDashboardSpeaker($request);

        // No profile / not verified yet: the calendar is not live.
        // Send them to the dashboard, which explains exactly where
        // the account stands — never a 404 or an empty calendar.
        if (! $speaker || ! $speaker->verified) {
            if ($fragment) {
                return response()->json(['message' => 'যাচাই সম্পন্ন হলেই বুকিং ক্যালেন্ডার চালু হবে।'], 403);
            }

            return redirect()->route('speaker.dashboard')
                ->with('status', 'যাচাই সম্পন্ন হলেই বুকিং ক্যালেন্ডার চালু হবে — আপনার আবেদনের বর্তমান অবস্থা ড্যাশবোর্ডে দেখুন।');
        }

        [$month, $slots] = $this->calendarMonthData($speaker, $request->input('month'));

        if ($fragment) {
            return view('partials.calendar', [
                'month' => $month, 'slots' => $slots, 'speaker' => $speaker,
                'linkBooking' => false, 'interactive' => true, 'anchor' => 'calendar',
                'calendarBaseUrl' => route('speaker.calendar'),
            ]);
        }
        // Stale requests (event day already gone, or the 72-hour
        // hold already lapsed) are not actionable — never list them
        // as if the speaker still owed a decision.
        $requestsQuery = Booking::where('speaker_id', $speaker->id)
            ->where('status', 'requested')
            ->whereDate('date', '>=', today())
            ->where(fn ($q) => $q->whereNull('hold_expires_at')
                ->orWhere('hold_expires_at', '>', now()))
            ->with('organiser')->orderBy('date');
        $requestsTotal = (clone $requestsQuery)->count();
        $requests = $requestsQuery->take(50)->get();
        $upcomingQuery = Booking::where('speaker_id', $speaker->id)
            ->where('status', 'confirmed')->where('date', '>=', today())
            ->orderBy('date');
        $upcomingTotal = (clone $upcomingQuery)->count();
        $upcoming = $upcomingQuery->take(25)->get();
        $importedSlotsQuery = $speaker->slots()
            ->where('status', 'booked')->whereNull('booking_id')->where('note', 'imported')
            ->whereDate('date', '>=', today())->orderBy('date');
        $importedSlotsTotal = (clone $importedSlotsQuery)->count();
        $importedSlots = $importedSlotsQuery->take(50)->get();
        // Waitlist visibility (read-only): who is waiting for which
        // date, in queue order. District comes from that day's slot
        // (waitlist entries themselves store no district).
        $waitlist = $speaker->waitlist()->with('organiser')
            ->whereIn('status', ['waiting', 'offered'])
            ->whereDate('date', '>=', today())
            ->orderBy('date')->orderBy('position')->get();
        $waitlistDistricts = $speaker->slots()
            ->where(function ($q) use ($waitlist) {
                foreach ($waitlist->map(fn ($w) => $w->date->toDateString())->unique() as $day) {
                    $q->orWhereDate('date', $day);
                }
                if ($waitlist->isEmpty()) {
                    $q->whereRaw('1 = 0');
                }
            })
            ->get()->keyBy(fn ($s) => $s->date->toDateString())
            ->map(fn ($s) => $s->district);

        $summary = $this->dashboardSummary($speaker);

        return view('speaker.calendar', compact('user', 'speaker', 'application', 'month', 'slots', 'requests', 'requestsTotal', 'upcoming', 'upcomingTotal', 'managedSpeakers', 'importedSlots', 'importedSlotsTotal', 'waitlist', 'waitlistDistricts', 'summary'));
    }

    /**
     * One month of calendar data, clamped like the public
     * profile: current month .. +24 months. Shared by the page,
     * the AJAX fragment and the block-form response so all three
     * always render the identical calendar.
     *
     * @return array{0: Carbon, 1: \Illuminate\Support\Collection}
     */
    private function calendarMonthData(Speaker $speaker, $monthInput): array
    {
        $month = $this->parseMonth($monthInput);
        $month = $month->lessThan(today()->startOfMonth())
            ? today()->startOfMonth()
            : ($month->greaterThan(today()->addMonths(24)->startOfMonth())
                ? today()->addMonths(24)->startOfMonth() : $month);
        $slots = $speaker->slots()
            ->whereDate('date', '>=', $month->toDateString())
            ->whereDate('date', '<=', $month->copy()->endOfMonth()->toDateString())
            ->get()->keyBy(fn ($s) => $s->date->toDateString());

        return [$month, $slots];
    }

    /** Rendered interactive calendar partial for AJAX responses. */
    private function calendarPartialHtml(Speaker $speaker, $monthInput): array
    {
        [$month, $slots] = $this->calendarMonthData($speaker, $monthInput);

        $html = view('partials.calendar', [
            'month' => $month, 'slots' => $slots, 'speaker' => $speaker,
            'linkBooking' => false, 'interactive' => true, 'anchor' => 'calendar',
            'calendarBaseUrl' => route('speaker.calendar'),
        ])->render();

        return [$month, $html];
    }

    /**
     * Resolve the account + selected managed profile for the
     * dashboard and calendar pages (profile selector included).
     *
     * @return array{0: User, 1: \Illuminate\Support\Collection, 2: ?Speaker, 3: ?VerificationApplication}
     */
    private function resolveDashboardSpeaker(Request $request): array
    {
        $user = $request->user();
        $managedSpeakers = $this->managedSpeakers($user);
        if (is_scalar($request->input('speaker_id'))) {
            $chosen = $managedSpeakers->firstWhere('id', (int) $request->input('speaker_id'));
            if ($chosen) {
                session(['managed_speaker_id' => $chosen->id]);
            }
        }
        $speaker = $this->speakerFor($user);
        $application = $speaker
            ? $speaker->applications()->latest('id')->first()
            : $this->latestApplication($user);

        return [$user, $managedSpeakers, $speaker, $application];
    }

    /** Get-started state: no profile yet, or waiting on verification. */
    private function getStarted(User $user, ?Speaker $speaker, ?VerificationApplication $application, $managedSpeakers)
    {
        $overview = $this->applicationOverview($user, $speaker, $application);
        $activities = $this->recentActivity($user, $speaker);
        // Soft-deleted profile: explain plainly instead of looking
        // like a brand-new account (and never 500).
        $deletedProfile = Speaker::onlyTrashed()
            ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('assistant_user_id', $user->id))
            ->latest('deleted_at')->first();

        return view('speaker.get-started', compact('user', 'speaker', 'application', 'managedSpeakers', 'overview', 'activities', 'deletedProfile'));
    }

    /**
     * Summary cards from the speaker's real booking records.
     * "অপেক্ষমাণ" means confirmed bookings still ahead — distinct
     * from new requests waiting for a decision.
     */
    private function dashboardSummary(Speaker $speaker): array
    {
        $bookings = Booking::where('speaker_id', $speaker->id);

        return [
            'total' => (clone $bookings)->count(),
            // Same stale filter as the requests list, so the card
            // and the list can never disagree.
            'requested' => (clone $bookings)->where('status', 'requested')
                ->whereDate('date', '>=', today())
                ->where(fn ($q) => $q->whereNull('hold_expires_at')
                    ->orWhere('hold_expires_at', '>', now()))->count(),
            // A future-dated "completed" row is not completed yet.
            'completed' => (clone $bookings)->where('status', 'completed')
                ->whereDate('date', '<=', today())->count(),
            'pending' => (clone $bookings)->where('status', 'confirmed')
                ->whereDate('date', '>=', today())->count(),
        ];
    }

    /**
     * Get-started overview: application/verification status and a
     * completion percentage derived from the profile fields (or,
     * before a profile exists, from the four verification steps).
     * No booking statistics are shown in this state.
     */
    private function applicationOverview(User $user, ?Speaker $speaker, ?VerificationApplication $application): array
    {
        $stepLabels = [
            'step_identity' => 'পরিচয় ও নথি',
            'step_video_call' => 'ভিডিও কলে পরিচয় মেলানো',
            'step_institution' => 'প্রতিষ্ঠান বা রেফারেন্স',
            'step_social' => 'অফিসিয়াল পেজ মেলানো',
        ];
        $stepsDone = $application
            ? collect(array_keys($stepLabels))->filter(fn ($field) => (bool) $application->{$field})->count()
            : 0;

        $statusLabel = match (true) {
            $speaker?->verified => 'যাচাইকৃত',
            $application?->status === 'pending' => 'আবেদন যাচাই চলছে',
            $application?->status === 'rejected' => 'আবেদন বাতিল হয়েছে',
            $application?->status === 'approved' => 'আবেদন অনুমোদিত',
            $user->isAssistant() && ! $speaker => 'প্রোফাইলের দায়িত্ব দেওয়া হয়নি',
            default => 'আবেদন বাকি',
        };

        if ($user->isAssistant() && ! $speaker) {
            return [
                'percent' => null,
                'missing' => ['বক্তা প্রোফাইলের দায়িত্ব'],
                'status_label' => $statusLabel,
                'status_note' => 'অ্যাডমিন কোনো বক্তার প্রোফাইলের সহকারী হিসেবে যুক্ত করলে এখানে সেই প্রোফাইলের সম্পূর্ণতা দেখা যাবে।',
                'action_label' => 'যোগাযোগ করুন',
                'action_url' => route('contact'),
            ];
        }

        if ($speaker) {
            $completion = $speaker->profileCompletion();
            // Assistants cannot apply (ApplicationController sends them
            // straight back) — never offer them the re-apply action.
            if ($user->isAssistant() && $application?->status === 'rejected') {
                return [
                    'percent' => $completion['percent'],
                    'missing' => $completion['missing'],
                    'status_label' => $statusLabel,
                    'status_note' => 'আবেদন বাতিল হয়েছে। আবার আবেদন বক্তাকে নিজের অ্যাকাউন্ট থেকে করতে হবে — সহকারী অ্যাকাউন্ট থেকে আবেদন করা যায় না।',
                    'action_label' => 'প্রোফাইল হালনাগাদ করুন',
                    'action_url' => route('speaker.profile.edit'),
                ];
            }

            return [
                'percent' => $completion['percent'],
                'missing' => $completion['missing'],
                'status_label' => $statusLabel,
                'status_note' => $application
                    ? "যাচাইয়ের চার ধাপের মধ্যে {$stepsDone}টি সম্পন্ন। প্রোফাইলের তথ্য এখনই ঠিক করে রাখা যাবে।"
                    : 'যাচাইয়ের আবেদন অনুমোদিত হলেই প্রোফাইল প্রকাশ হবে।',
                'action_label' => 'প্রোফাইল হালনাগাদ করুন',
                'action_url' => route('speaker.profile.edit'),
            ];
        }

        // No profile yet. The completion card must agree with the
        // state card below it: a pending application is not an
        // invitation to apply again (that loops), and an approved
        // application with no profile is an admin problem to raise,
        // not "100% complete".
        if ($application?->status === 'approved') {
            return [
                'percent' => null,
                'missing' => ['বক্তা প্রোফাইল'],
                'status_label' => $statusLabel,
                'status_note' => 'আবেদন অনুমোদিত, কিন্তু এই অ্যাকাউন্টের সঙ্গে যুক্ত বক্তা প্রোফাইল পাওয়া যাচ্ছে না। অ্যাডমিনের সঙ্গে যোগাযোগ করুন — আমরা বিষয়টি দেখে ঠিক করে দেব।',
                'action_label' => 'যোগাযোগ করুন',
                'action_url' => route('contact'),
            ];
        }
        if ($application?->status === 'pending') {
            return [
                'percent' => (int) round($stepsDone / count($stepLabels) * 100),
                'missing' => array_values(array_filter($stepLabels, fn ($label, $field) => ! $application->{$field}, ARRAY_FILTER_USE_BOTH)),
                'status_label' => $statusLabel,
                'status_note' => "যাচাইয়ের চার ধাপের মধ্যে {$stepsDone}টি সম্পন্ন। আবেদন জমা আছে — সিদ্ধান্ত হলে জানানো হবে, নতুন করে কিছু জমা দিতে হবে না।",
                'action_label' => 'যোগাযোগ করুন',
                'action_url' => route('contact'),
            ];
        }

        return [
            'percent' => $application ? (int) round($stepsDone / count($stepLabels) * 100) : 0,
            'missing' => $application
                ? array_values(array_filter($stepLabels, fn ($label, $field) => ! $application->{$field}, ARRAY_FILTER_USE_BOTH))
                : array_values($stepLabels),
            'status_label' => $statusLabel,
            'status_note' => $application
                ? "যাচাইয়ের চার ধাপের মধ্যে {$stepsDone}টি সম্পন্ন।"
                : 'আবেদন দিয়ে প্রোফাইল তৈরি ও যাচাই শুরু হবে।',
            'action_label' => $user->isAssistant()
                ? 'যোগাযোগ করুন'
                : ($application?->status === 'rejected' ? 'আবার আবেদন করুন' : 'যাচাইয়ের আবেদন করুন'),
            'action_url' => $user->isAssistant() ? route('contact') : route('applications.create'),
        ];
    }

    /**
     * Recent real activity: booking updates for this profile, new
     * chat messages in threads the account can access, and the
     * account's latest notifications — newest first.
     */
    private function recentActivity(User $user, ?Speaker $speaker): array
    {
        $activities = collect();

        if ($speaker) {
            $statusLabels = [
                'requested' => 'নতুন বুকিং অনুরোধ',
                'confirmed' => 'বুকিং নিশ্চিত হয়েছে',
                'completed' => 'বুকিং সম্পন্ন হয়েছে',
                'cancelled' => 'বুকিং বাতিল হয়েছে',
                'expired' => 'বুকিং অনুরোধের সময় শেষ',
            ];
            Booking::where('speaker_id', $speaker->id)
                ->with('organiser')->latest('updated_at')->take(5)->get()
                ->each(function (Booking $booking) use ($activities, $statusLabels) {
                    $activities->push([
                        'icon' => $booking->status === 'completed' ? 'check' : 'inbox',
                        'title' => ($statusLabels[$booking->status] ?? 'বুকিং হালনাগাদ').' — '.$booking->organiser->name,
                        'meta' => $booking->date->format('d M Y').($booking->district ? ' · '.$booking->district : ''),
                        'url' => route('bookings.show', $booking),
                        'at' => $booking->updated_at,
                    ]);
                });
        }

        $speakerIds = $user->speaker()->pluck('id')
            ->concat($user->assistedSpeakers()->pluck('id'))
            ->unique()->all();
        ChatMessage::query()
            ->with(['user', 'thread'])
            ->where('user_id', '!=', $user->id)
            ->whereHas('thread', function ($query) use ($user, $speakerIds) {
                $query->where('organiser_id', $user->id);
                if ($speakerIds) {
                    $query->orWhereIn('speaker_id', $speakerIds);
                }
            })
            ->latest('id')->take(5)->get()
            ->each(function (ChatMessage $message) use ($activities) {
                $activities->push([
                    'icon' => 'chat',
                    'title' => 'নতুন বার্তা — '.$message->user->name,
                    'meta' => \Illuminate\Support\Str::limit($message->body, 80),
                    'url' => route('chat.show', $message->thread),
                    'at' => $message->created_at,
                ]);
            });

        $notificationLabels = [
            'booking_requested' => 'নতুন বুকিং অনুরোধ এসেছে',
            'booking_confirmed' => 'বুকিং নিশ্চিত হয়েছে',
            'booking_cancelled' => 'বুকিং বাতিল হয়েছে',
            'booking_hold_expired' => 'বুকিং অনুরোধের সময় শেষ',
            'chat_message' => 'নতুন চ্যাট বার্তা',
            'verification_approved' => 'আপনার প্রোফাইল যাচাই হয়েছে',
            'verification_rejected' => 'আপনার যাচাই আবেদন বাতিল হয়েছে',
            'reverification_started' => 'আপনার প্রোফাইলের পুনঃযাচাই শুরু হয়েছে',
            'reverification_approved' => 'পুনঃযাচাই সম্পন্ন হয়েছে',
            'reverification_rejected' => 'পুনঃযাচাই সম্পন্ন হয়নি',
            'reverify_due' => 'পুনঃযাচাইয়ের সময় হয়েছে',
            'question_asked' => 'আপনাকে একটি প্রশ্ন করা হয়েছে',
            'question_answered' => 'আপনার প্রশ্নের উত্তর এসেছে',
            'question_published' => 'আপনার প্রশ্নোত্তর প্রকাশিত হয়েছে',
            'question_rejected' => 'আপনার প্রশ্নটি প্রকাশ করা হয়নি',
            'waitlist_offered' => 'আপনার পছন্দের তারিখ ফাঁকা হয়েছে',
            'premium_approved' => 'প্রিমিয়াম অনুমোদিত হয়েছে',
            'premium_rejected' => 'প্রিমিয়াম অনুরোধ বাতিল হয়েছে',
            'payment_recorded' => 'নতুন অগ্রিম পেমেন্টের রেকর্ড যাচাই বাকি',
            'advance_payment_recorded' => 'অগ্রিম পেমেন্টের রেকর্ড জমা হয়েছে',
            'payment_approved' => 'অগ্রিম পেমেন্ট অনুমোদিত হয়েছে',
            'payment_rejected' => 'অগ্রিম পেমেন্টের রেকর্ড বাতিল হয়েছে',
            'payment_refunded' => 'অগ্রিম ফেরত দেওয়া হয়েছে',
            'payment_refund_decision' => 'পেমেন্ট ফেরতের সিদ্ধান্ত দরকার',
            'review_submitted' => 'নতুন রিভিউ যাচাই বাকি',
            'review_approved' => 'আপনার রিভিউ প্রকাশিত হয়েছে',
            'review_rejected' => 'আপনার রিভিউ প্রকাশ করা হয়নি',
            'report_resolved' => 'আপনার রিপোর্ট নিষ্পত্তি হয়েছে',
            'report_dismissed' => 'আপনার রিপোর্ট যাচাই করা হয়েছে',
            'meeting_link_updated' => 'মিটিং লিংক হালনাগাদ হয়েছে',
            'reminder' => 'অনুষ্ঠানের রিমাইন্ডার',
        ];
        // Booking and chat rows above already represent these
        // events — showing their notifications too would list the
        // same thing twice.
        $duplicatedTypes = ['booking_requested', 'booking_confirmed', 'booking_cancelled', 'chat_message'];
        $user->notifications()->latest()->take(20)->get()
            ->reject(fn ($notification) => in_array($notification->data['type'] ?? null, $duplicatedTypes, true))
            ->take(5)
            ->each(function ($notification) use ($activities, $notificationLabels) {
                $data = $notification->data ?? [];
                $meta = $data['excerpt'] ?? $data['body'] ?? null;
                if ($meta === null) {
                    $rawDate = $data['date'] ?? $data['due'] ?? null;
                    if ($rawDate) {
                        try {
                            // Never show a raw ISO date as the meta.
                            $meta = Carbon::parse($rawDate)->locale('bn')->isoFormat('D MMMM YYYY');
                        } catch (\Throwable) {
                            $meta = null;
                        }
                    }
                    if (! empty($data['speaker'])) {
                        $meta = $data['speaker'].($meta ? ' · '.$meta : '');
                    }
                }
                $activities->push([
                    'icon' => 'bell',
                    'title' => $data['title'] ?? ($notificationLabels[$data['type'] ?? ''] ?? 'বিজ্ঞপ্তি'),
                    'meta' => $meta,
                    'url' => route('notifications.index'),
                    'at' => $notification->created_at,
                ]);
            });

        return $activities->sortByDesc('at')->take(8)->values()->all();
    }

    public function confirm(Request $request, Booking $booking, CalendarService $calendar)
    {
        abort_unless($request->user()->managesSpeaker($booking->speaker), 403);
        $calendar->confirmBooking($booking, $request->user());
        return back()->with('status', 'বুকিং নিশ্চিত হয়েছে — রিমাইন্ডার সাজানো হয়েছে।');
    }

    /**
     * Set the meeting link for a CONFIRMED online booking. The link
     * is shown only to the two parties of that booking, never publicly.
     */
    public function setMeetingLink(Request $request, Booking $booking)
    {
        abort_unless($request->user()->managesSpeaker($booking->speaker), 403);
        if ($booking->status !== 'confirmed') {
            return back()->withErrors(['meeting_link' => 'শুধু নিশ্চিত বুকিংয়ে মিটিং লিংক দেওয়া যায়।'])->withInput();
        }

        $data = $request->validate([
            // http(s) only: a meeting link is a web link, and an
            // ftp:/javascript: value must never be stored or shown.
            // https only: an http meeting link can be intercepted /
            // spoofed on the way to the organiser.
            'meeting_link' => ['nullable', 'string', 'max:255', 'regex:/^https:\/\/[^\s]+$/i'],
        ], [
            'meeting_link.regex' => 'মিটিং লিংক অবশ্যই https:// দিয়ে শুরু হতে হবে — http:// লিংক নিরাপদ নয় বলে গ্রহণ করা হয় না।',
            'meeting_link.max' => 'মিটিং লিংক সর্বোচ্চ ২৫৫ অক্ষরের হতে হবে।',
        ]);
        $oldLink = $booking->meeting_link;
        $newLink = $data['meeting_link'] ?? null;
        $booking->update(['meeting_link' => $newLink]);
        if ($oldLink !== $newLink && $booking->organiser) {
            // The organiser is the one who needs the link — tell
            // them it was set / changed / removed instead of
            // leaving them to discover it by chance.
            [$type, $title] = match (true) {
                $newLink === null => ['meeting_link_updated', 'মিটিং লিংক সরিয়ে দেওয়া হয়েছে'],
                $oldLink === null => ['meeting_link_updated', 'মিটিং লিংক দেওয়া হয়েছে'],
                default => ['meeting_link_updated', 'মিটিং লিংক বদলানো হয়েছে'],
            };
            \App\Support\SafeNotify::send($booking->organiser, new DecisionNotification(
                $type, $title,
                $booking->speaker->name.'-এর '.$booking->date->format('d M Y').' তারিখের অনুষ্ঠানের মিটিং লিংক '
                    .($newLink === null ? 'সরিয়ে দেওয়া হয়েছে।' : 'বুকিং পাতায় দেখা যাবে।'),
                route('bookings.show', $booking),
                ['booking_id' => $booking->id],
            ));
        }

        return back()->with('status', ($data['meeting_link'] ?? null)
            ? 'মিটিং লিংক সংরক্ষিত হয়েছে — শুধু এই বুকিংয়ের দুই পক্ষ দেখতে পাবেন।'
            : 'মিটিং লিংক সরিয়ে দেওয়া হয়েছে।');
    }

    /**
     * Record an advance payment (manual bKash/Nagad, TrxID). Record
     * only — no money moves here; the admin verifies and approves.
     */
    public function recordPayment(Request $request, Booking $booking)
    {
        $user = $request->user();
        // Only the organiser who paid (or the admin) records an
        // advance — the speaker side must not record its own payment.
        abort_unless($user && ($booking->organiser_id === $user->id
            || $user->isAdmin()), 403);
        if (! in_array($booking->status, ['requested', 'confirmed'], true)) {
            return back()->withErrors(['amount_bdt' => 'শুধু চলমান বুকিংয়ে অগ্রিম রেকর্ড করা যায়।'])->withInput();
        }

        // H2: normalize before the unique rules see the value.
        $request->merge(['trx_id' => \App\Support\TrxId::normalize($request->input('trx_id'))]);
        $data = $request->validate([
            'amount_bdt' => 'required|integer|min:1|max:1000000',
            'payment_method' => 'required|in:bkash,nagad',
            'trx_id' => [
                'required', 'string', 'max:100',
                // The same TrxID cannot be recorded twice for the
                // same payment method (rejected records may retry).
                \Illuminate\Validation\Rule::unique('booking_payments', 'trx_id')
                    ->where(fn ($q) => $q->where('payment_method', $request->input('payment_method'))
                        ->where('status', '!=', 'rejected')),
                // Cross-table: the same method+TrxID cannot already
                // be a premium request (rejected may retry).
                \Illuminate\Validation\Rule::unique('premium_requests', 'trx_id')
                    ->where(fn ($q) => $q->where('payment_method', $request->input('payment_method'))
                        ->where('status', '!=', 'rejected')),
            ],
        ], [
            'trx_id.unique' => 'এই TrxID দিয়ে আগেই একটি পেমেন্ট রেকর্ড করা হয়েছে।',
        ]);

        // M6: advance total may not exceed a known fixed fee.
        $speakerFee = $booking->speaker?->fee_type === 'fixed'
            ? max((int) ($booking->speaker->fee_inperson ?? 0), (int) ($booking->speaker->fee_online ?? 0))
            : 0;
        if ($speakerFee > 0) {
            $alreadyRecorded = (int) $booking->payments()
                ->whereIn('status', ['pending', 'approved'])->sum('amount_bdt');
            if ($alreadyRecorded + (int) $data['amount_bdt'] > $speakerFee) {
                return back()->withErrors(['amount_bdt' =>
                    'অগ্রিমের মোট পরিমাণ নির্ধারিত ফি (৳'.number_format($speakerFee).') ছাড়িয়ে যাচ্ছে — এর বেশি অগ্রিম রেকর্ড করা যাবে না। যাচাই করে সঠিক পরিমাণ দিন।',
                ])->withInput();
            }
        }

        try {
            $payment = $booking->payments()->create([
            'recorded_by' => $user->id,
            'amount_bdt' => $data['amount_bdt'],
            'payment_method' => $data['payment_method'],
            'trx_id' => $data['trx_id'],
            'status' => 'pending',
            // Draft commission snapshot from the booking, if set.
            'commission_percent' => $booking->commission_percent,
            'commission_amount_bdt' => $booking->commission_percent !== null
                ? (int) round($data['amount_bdt'] * (float) $booking->commission_percent / 100)
                : null,
            ]);
        } catch (\Illuminate\Database\QueryException) {
            // DB unique index raced the validation (H2).
            return back()->withErrors(['trx_id' => 'এই TrxID দিয়ে আগেই একটি পেমেন্ট রেকর্ড করা হয়েছে।'])->withInput();
        }

        // Tell the speaker side (owner + assistant, whoever did
        // not record it) that an advance was recorded and is
        // waiting on admin verification.
        $speaker = $booking->speaker;
        collect([$speaker?->user, $speaker?->assistant])
            ->filter(fn ($recipient) => $recipient && $recipient->id !== $user->id)
            ->unique('id')
            ->each(fn ($recipient) => \App\Support\SafeNotify::send($recipient, new DecisionNotification(
                'advance_payment_recorded',
                'অগ্রিম পেমেন্টের রেকর্ড জমা হয়েছে',
                $booking->date->format('d M Y').' তারিখের অনুষ্ঠানের জন্য ৳'.number_format($data['amount_bdt'])
                    .' অগ্রিমের রেকর্ড জমা হয়েছে — অ্যাডমিন TrxID যাচাই করে অনুমোদন করবেন।',
                route('bookings.show', $booking),
                ['booking_id' => $booking->id, 'payment_id' => $payment->id],
            )));

        return back()->with('status', 'অগ্রিম পেমেন্টের রেকর্ড জমা হয়েছে — অ্যাডমিন TrxID যাচাই করে অনুমোদন করবেন।');
    }

    public function editProfile(Request $request)
    {
        [$speaker, $redirect] = $this->speakerOrRedirect($request);
        if ($redirect) {
            return $redirect;
        }
        $districts = District::with('division')->orderBy('name')->get();
        $managedSpeakers = $this->managedSpeakers($request->user());

        return view('speaker.edit-profile', compact('speaker', 'districts', 'managedSpeakers'));
    }

    public function updateProfile(Request $request)
    {
        [$speaker, $redirect] = $this->speakerOrRedirect($request);
        if ($redirect) {
            return $redirect;
        }
        $isAssistant = $request->user()->assistsSpeaker($speaker);
        // Snapshot for the post-verification re-review flag (H4).
        $before = [];
        foreach (array_keys(Speaker::RE_REVIEW_FIELDS) as $field) {
            $before[$field] = $speaker->{$field};
        }
        $wasFlagged = (bool) $speaker->needs_re_review;

        $topicKeys = array_keys(Speaker::TOPICS_BY_CATEGORY[$speaker->category] ?? Speaker::TOPICS);

        // Education: at most 10 real degrees. Empty rows (the
        // form's spare row) must not count — with 10 degrees saved
        // the spare blank row used to make every save fail.
        $submittedEducation = $request->input('education_rows');
        if (is_array($submittedEducation)) {
            $nonEmptyEducation = collect($submittedEducation)
                ->filter(fn ($row) => is_array($row)
                    && (trim((string) ($row['degree'] ?? '')) !== ''
                        || trim((string) ($row['institution'] ?? '')) !== ''))
                ->count();
            if ($nonEmptyEducation > 10) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'education_rows' => 'সর্বোচ্চ ১০টি শিক্ষাগত যোগ্যতা দেওয়া যায় — বাড়তি সারি খালি করে আবার সংরক্ষণ করুন।',
                ]);
            }
        }

        $data = $request->validate([
            'designation' => 'nullable|string|max:255',
            'institution' => 'nullable|string|max:255',
            'experience_years' => 'nullable|integer|min:0|max:80',
            'education_degree' => 'nullable|string|max:255',
            'education_institution' => 'nullable|string|max:255',
            'education_rows' => 'nullable|array|max:50',
            'education_rows.*.degree' => 'nullable|string|max:255',
            'education_rows.*.institution' => 'nullable|string|max:255',
            'district_id' => 'nullable|integer|exists:districts,id',
            'bio' => 'nullable|string|max:3000',
            'topics' => 'nullable|array',
            'topics.*' => 'in:'.implode(',', $topicKeys),
            'fee_type' => 'nullable|in:free,fixed,negotiable',
            'fee_online' => 'nullable|integer|min:0|max:10000000',
            'fee_inperson' => 'nullable|integer|min:0|max:10000000',
            'online_available' => 'nullable|boolean',
            'allow_multiple_per_day' => 'nullable|boolean',
            'max_bookings_per_day' => 'nullable|integer|min:1|max:10',
            'demo_video_url' => 'nullable|url|max:255',
            'demo_video_url_2' => 'nullable|url|max:255',
            'demo_audio_url' => 'nullable|url|max:255',
            'facebook_url' => 'nullable|url|max:255',
            'youtube_url' => 'nullable|url|max:255',
            // WhatsApp: shown publicly only when premium + opted in.
'whatsapp_number' => ['nullable', 'string', 'min:7', 'max:20', 'regex:/^\+?[0-9][0-9\s\-]*[0-9]$/'],
            'whatsapp_opt_in' => 'nullable|boolean',
            // Premium-only extra demo slots.
            'demo_video_url_3' => 'nullable|url|max:255',
            'demo_video_url_4' => 'nullable|url|max:255',
            // Photo: phone photos are accepted up to 10MB and stored
            // compressed under 200KB (ImageUpload) — speakers should
            // not have to shrink images themselves.
            'photo' => 'nullable|image|mimes:jpeg,png,webp|max:10240',
            'remove_photo' => 'nullable|boolean',
            // Premium-only gallery images (max 4, stored under 200KB).
            'gallery_images' => 'nullable|array',
            'gallery_images.*' => 'nullable|image|mimes:jpeg,png,webp|max:10240',
            'remove_gallery' => 'nullable|array',
            'remove_gallery.*' => 'string|max:255',
        ], [
            'education_rows.max' => 'সর্বোচ্চ ১০টি শিক্ষাগত যোগ্যতা দেওয়া যায়।',
            'photo.image' => 'প্রোফাইল ছবি হিসেবে একটি ছবি দিন (JPEG, PNG বা WebP)।',
            'photo.mimes' => 'প্রোফাইল ছবি JPEG, PNG বা WebP হতে হবে।',
            'photo.max' => 'প্রোফাইল ছবি সর্বোচ্চ ১০MB হতে পারে।',
            'gallery_images.*.image' => 'গ্যালারিতে শুধু ছবি দেওয়া যায় (JPEG, PNG বা WebP)।',
            'gallery_images.*.mimes' => 'গ্যালারির ছবি JPEG, PNG বা WebP হতে হবে।',
            'gallery_images.*.max' => 'গ্যালারির প্রতিটি ছবি সর্বোচ্চ ১০MB হতে পারে।',
        ]);

        // fee_type is NOT NULL with a DB default: an empty placeholder
        // choice keeps the current value instead of crashing or
        // silently becoming 'free'.
        if (($data['fee_type'] ?? null) === null) {
            unset($data['fee_type']);
        }

        // Topics: the form always submits, so no checkbox ticked
        // means "no topics" — not "keep the old ones". Exception:
        // if none of the existing topics belong to the current
        // category list (an admin changed the category), the form
        // could not show them ticked, so an empty submit is not a
        // deliberate wipe — preserve them.
        $submittedTopics = array_values($data['topics'] ?? []);
        $existingTopics = $speaker->topics ?? [];
        $data['topics'] = ($submittedTopics === [] && $existingTopics !== []
            && array_intersect($existingTopics, $topicKeys) === [])
            ? $existingTopics
            : $submittedTopics;

        $degree = trim($data['education_degree'] ?? '');
        $eduInstitution = trim($data['education_institution'] ?? '');
        $educationRows = $data['education_rows'] ?? null;
        unset($data['education_degree'], $data['education_institution'], $data['education_rows']);
        if (is_array($educationRows)) {
            // The edit form submits every row — save them all, never
            // silently drop degrees beyond the first.
            $rows = collect($educationRows)
                ->map(fn ($row) => [
                    'degree' => trim($row['degree'] ?? '') ?: null,
                    'institution' => trim($row['institution'] ?? '') ?: null,
                ])
                ->filter(fn ($row) => $row['degree'] !== null || $row['institution'] !== null)
                ->values()->all();
            $data['education'] = $rows ?: null;
        } else {
            // Legacy single-row fields: replace the first row only and
            // preserve any extra degrees already on the profile.
            $extraRows = array_slice($speaker->education ?? [], 1);
            $firstRow = ($degree !== '' || $eduInstitution !== '')
                ? [['degree' => $degree ?: null, 'institution' => $eduInstitution ?: null]]
                : [];
            $rows = array_merge($firstRow, $extraRows);
            $data['education'] = $rows ?: null;
        }

        if (array_key_exists('district_id', $data)) {
            $data['division_id'] = $data['district_id']
                ? District::find($data['district_id'])?->division_id
                : null;
        }

        // Assistant scope (audit H7): an assistant manages the
        // calendar/bookings/chat, but identity, fee and WhatsApp
        // fields are owner-only. The edit form hides those sections
        // for assistants, so absent fields mean "unchanged" — but a
        // crafted submit that tries to CHANGE one is denied.
        if ($isAssistant) {
            if (! $request->has('topics')) {
                $data['topics'] = $speaker->topics ?? [];
            }
            if (! $request->hasAny(['education_rows', 'education_degree', 'education_institution'])) {
                $data['education'] = $speaker->education;
            }
            $restricted = [
                'designation', 'institution', 'education', 'topics',
                'demo_video_url', 'demo_video_url_2', 'demo_video_url_3',
                'demo_video_url_4', 'demo_audio_url', 'facebook_url',
                'youtube_url', 'fee_type', 'fee_online', 'fee_inperson',
                'whatsapp_number',
            ];
            $attempted = $request->hasFile('photo') || $request->hasFile('gallery_images')
                || $request->boolean('remove_photo')
                || ! empty($data['remove_gallery'] ?? [])
                || ($request->has('whatsapp_opt_in')
                    && $request->boolean('whatsapp_opt_in') !== (bool) $speaker->whatsapp_opt_in);
            foreach ($restricted as $field) {
                if (array_key_exists($field, $data)
                    && $this->normalizedProfileValue($field, $data[$field])
                        !== $this->normalizedProfileValue($field, $speaker->{$field})) {
                    $attempted = true;
                    break;
                }
            }
            if ($attempted) {
                return back()->withErrors(['profile' =>
                    'সহকারী হিসেবে পদবি, প্রতিষ্ঠান, শিক্ষা, বিষয়, লিংক, ছবি, ফি বা হোয়াটসঅ্যাপ বদলানো যায় না — এগুলো বক্তা নিজে বদলাবেন। ক্যালেন্ডার, বুকিং ও চ্যাট আপনি চালাতে পারবেন।'])
                    ->withInput($request->except(['photo', 'gallery_images']));
            }
            // Unchanged restricted values are dropped, never saved
            // over the owner's data.
            foreach ([...$restricted, 'whatsapp_opt_in'] as $field) {
                unset($data[$field]);
            }
        }

        if ($request->hasFile('photo')) {
            $oldPhoto = $speaker->photo_path;
            $data['photo_path'] = ImageUpload::storeUnder200Kb(
                $request->file('photo'), 'speakers/'.$speaker->id, 'photo', 800);
            if ($oldPhoto && $oldPhoto !== $data['photo_path']) {
                Storage::disk('public')->delete($oldPhoto);
            }
        } elseif ($request->boolean('remove_photo') && $speaker->photo_path) {
            Storage::disk('public')->delete($speaker->photo_path);
            $data['photo_path'] = null;
        }
        unset($data['photo'], $data['remove_photo']);
        // Extra demo / gallery slots are premium-only: ignore them
        // silently for free profiles so nothing leaks by mistake.
        if (! $speaker->isPremium()) {
            unset($data['demo_video_url_3'], $data['demo_video_url_4']);
        }
        // Gallery removals happen before additions and stay allowed
        // even after premium expires — a speaker must always be able
        // to take their own photos down.
        $removeGallery = $data['remove_gallery'] ?? [];
        unset($data['remove_gallery']);
        if ($removeGallery) {
            $kept = array_values(array_diff($speaker->gallery_images ?? [], $removeGallery));
            foreach (array_diff($speaker->gallery_images ?? [], $kept) as $removed) {
                Storage::disk('public')->delete($removed);
            }
            $data['gallery_images'] = $kept;
        }
        if ($request->hasFile('gallery_images') && $speaker->isPremium()) {
            // $data['gallery_images'] here is the uploaded files, not
            // the stored paths — start from the kept/stored list.
            $existing = $removeGallery
                ? ($data['gallery_images'] ?? [])
                : ($speaker->gallery_images ?? []);
            $newFiles = $request->file('gallery_images');
            if (count($existing) + count($newFiles) > 4) {
                // Never silently drop the extra files.
                return back()->withErrors(['gallery_images' =>
                    'গ্যালারিতে সর্বোচ্চ ৪টি ছবি রাখা যায় — এখন '.count($existing).'টি আছে, আর '
                    .count($newFiles).'টি তোলা যাবে না। আগে কিছু ছবি সরিয়ে তারপর তুলুন।'])
                    ->withInput($request->except(['photo', 'gallery_images']));
            }
            foreach ($newFiles as $file) {
                $existing[] = ImageUpload::storeUnder200Kb(
                    $file, 'speakers/'.$speaker->id.'/gallery', 'gallery_images', 1200);
            }
            $data['gallery_images'] = $existing;
        } elseif (! $removeGallery) {
            // Not premium (or no new files) and nothing removed:
            // never store raw uploads. (The old isset() check let
            // a non-premium upload through into the update, which
            // crashed trying to save UploadedFile objects.)
            unset($data['gallery_images']);
        }
        // Fee coupling (low): fixed needs a real amount; free /
        // negotiable clears stored amounts so a stale price can
        // never show or cap an advance. Online fee only counts
        // when online is actually offered.
        // Assistants never touch fees (H7): skip the coupling
        // entirely for them, otherwise merely switching
        // online_available off would null the stored fee_online
        // below — an indirect fee deletion. The speaker turning
        // online off themselves still clears it, as before.
        $feeType = $data['fee_type'] ?? $speaker->fee_type;
        if ($isAssistant) {
            unset($data['fee_online'], $data['fee_inperson']);
        } elseif ($feeType === 'fixed') {
            // Absent fee fields mean "unchanged" (assistant form
            // hides fee section, H7) — fall back to stored amounts
            // instead of treating them as cleared.
            $onlineFee = $request->boolean('online_available')
                ? ($request->has('fee_online') ? ($data['fee_online'] ?? null) : $speaker->fee_online)
                : null;
            $inpersonFee = $request->has('fee_inperson')
                ? ($data['fee_inperson'] ?? null)
                : $speaker->fee_inperson;
            if (! ($onlineFee > 0) && ! ($inpersonFee > 0)) {
                return back()->withErrors(['fee_inperson' =>
                    'নির্ধারিত ফি বেছে নিলে অনলাইন বা সরাসরি — অন্তত একটি ফির পরিমাণ (০-এর বেশি) দিতে হবে।',
                ])->withInput();
            }
            $data['fee_online'] = $onlineFee > 0 ? $onlineFee : null;
            $data['fee_inperson'] = $inpersonFee > 0 ? $inpersonFee : null;
        } elseif (in_array($feeType, ['free', 'negotiable'], true)) {
            $data['fee_online'] = null;
            $data['fee_inperson'] = null;
        }
        $data['online_available'] = $request->boolean('online_available');
        $data['allow_multiple_per_day'] = $request->boolean('allow_multiple_per_day');
        // M5 cap: multi-per-day without a chosen cap defaults to 3;
        // single-event speakers are capped at 1.
        $data['max_bookings_per_day'] = $data['allow_multiple_per_day']
            ? max(2, (int) ($data['max_bookings_per_day'] ?? $speaker->max_bookings_per_day ?? 3))
            : 1;
        if ($data['allow_multiple_per_day'] && (int) ($data['max_bookings_per_day'] ?? 0) < 2) {
            $data['max_bookings_per_day'] = 3;
        }
        // H7: WhatsApp opt-in is owner-only; assistants cannot flip it.
        if (! $isAssistant) {
            $data['whatsapp_opt_in'] = $request->boolean('whatsapp_opt_in');
        }

        $speaker->update($data);
        ActivityLog::record($request->user(), 'speaker.profile_updated', $speaker);

        // Post-verification identity edits flag the profile for
        // admin re-review (audit H4). The verified badge stays up;
        // the admin clears the flag after checking, or re-verifies.
        $flaggedFields = [];
        if ($speaker->verified) {
            foreach (array_keys(Speaker::RE_REVIEW_FIELDS) as $field) {
                if (array_key_exists($field, $data)
                    && $this->normalizedProfileValue($field, $data[$field])
                        !== $this->normalizedProfileValue($field, $before[$field])) {
                    $flaggedFields[] = $field;
                }
            }
        }
        if ($flaggedFields !== []) {
            $speaker->flagForReReview($flaggedFields);
            if (! $wasFlagged) {
                foreach (User::where('is_admin', true)->get() as $admin) {
                    \App\Support\SafeNotify::send($admin, new DecisionNotification(
                        'profile_re_review',
                        'যাচাইকৃত প্রোফাইলে পরিচয়-তথ্য বদলেছে — আবার দেখুন',
                        $speaker->name.'-এর প্রোফাইলে বদলেছে: '
                            .implode(', ', $speaker->reReviewFieldLabels())
                            .'। যাচাই ব্যাজ এখনো আছে — দেখে পতাকা সরান অথবা পুনঃযাচাই শুরু করুন।',
                        route('admin.speakers.show', $speaker),
                        ['speaker_id' => $speaker->id],
                    ));
                }
            }

            return back()->with('status', 'প্রোফাইল হালনাগাদ হয়েছে। পরিচয়-সংক্রান্ত তথ্য বদলানোয় অ্যাডমিন আবার যাচাই করে দেখবেন।');
        }

        return back()->with('status', 'প্রোফাইল হালনাগাদ হয়েছে।');
    }

    /** Comparable form of a profile field (for change detection). */
    private function normalizedProfileValue(string $field, $value)
    {
        return match ($field) {
            'topics', 'gallery_images' => collect($value ?? [])->sort()->values()->all(),
            'education' => collect($value ?? [])
                ->map(fn ($row) => [
                    'degree' => trim((string) ($row['degree'] ?? '')) ?: null,
                    'institution' => trim((string) ($row['institution'] ?? '')) ?: null,
                ])
                ->filter(fn ($row) => $row['degree'] !== null || $row['institution'] !== null)
                ->values()->all(),
            'fee_online', 'fee_inperson', 'experience_years', 'district_id' =>
                $value === null || $value === '' ? null : (int) $value,
            default => is_string($value) ? (trim($value) ?: null) : $value,
        };
    }

    /**
     * Block / unblock a day — or a whole range when date_to is
     * given (holiday / travel). Single-day behaviour is unchanged;
     * a range reports how many days changed and which were skipped
     * and why, instead of failing the whole range on one conflict.
     */
    public function blockDay(Request $request, CalendarService $calendar)
    {
        // app.js submits this form via fetch (Accept: JSON) so the
        // calendar updates without a full page refresh. The plain
        // POST + redirect behaviour below is unchanged for no-JS.
        // Validation failures answer 422 JSON automatically for
        // AJAX (including CalendarService conflicts); the manual
        // error returns are converted the same way.
        $ajax = $request->expectsJson() || $request->ajax();
        $fail = function (array $errors) use ($ajax) {
            if ($ajax) {
                throw \Illuminate\Validation\ValidationException::withMessages($errors);
            }

            return back()->withErrors($errors)->withInput();
        };
        $done = function (string $message, Speaker $speaker) use ($request, $ajax) {
            if (! $ajax) {
                return back()->with('status', $message)->withInput();
            }
            // Re-render the month the speaker is looking at (the
            // form sends calendar_month); fall back to the changed
            // date's month.
            [$month, $html] = $this->calendarPartialHtml(
                $speaker,
                $request->input('calendar_month') ?: substr((string) $request->input('date'), 0, 7)
            );

            return response()->json([
                'message' => $message,
                'month' => $month->format('Y-m'),
                'calendar_html' => $html,
            ]);
        };

        [$speaker, $redirect] = $this->speakerOrRedirect($request);
        if ($redirect) {
            return $ajax
                ? response()->json(['message' => 'এই কাজটি আপনার অ্যাকাউন্ট থেকে করা যাবে না।'], 403)
                : $redirect;
        }
        $data = $request->validate([
            'date' => 'required|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d|after_or_equal:date',
            'blocked' => 'required|boolean',
        ], [
            'date.date_format' => 'তারিখ সঠিক হতে হবে (YYYY-MM-DD)।',
            'date_to.date_format' => 'শেষ তারিখ সঠিক হতে হবে (YYYY-MM-DD)।',
            'date_to.after_or_equal' => 'শেষ তারিখ শুরুর তারিখের আগে হতে পারে না।',
        ]);
        $date = Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay();
        $dateTo = ! empty($data['date_to'])
            ? Carbon::createFromFormat('Y-m-d', $data['date_to'])->startOfDay()
            : $date->copy();
        if ($date->diffInDays($dateTo) > 365) {
            return $fail(['date_to' => 'একবারে সর্বোচ্চ ৩৬৬ দিনের পরিসর বদলানো যায়।']);
        }
        if ((bool) $data['blocked']) {
            // Blocking only makes sense inside the bookable window.
            // (Unblocking stays unrestricted so stale days can clear.)
            $max = today()->addMonths(24)->endOfMonth();
            if ($date->lessThan(today())) {
                return $fail(['date' => 'অতীতের তারিখ বন্ধ করা যাবে না — আজ বা আগামী তারিখ বেছে নিন।']);
            }
            if ($date->greaterThan($max)) {
                return $fail(['date' => 'আগামী ২৪ মাসের বাইরের তারিখ বন্ধ করা যাবে না।']);
            }
            if ($dateTo->greaterThan($max)) {
                return $fail(['date_to' => 'আগামী ২৪ মাসের বাইরের তারিখ বন্ধ করা যাবে না।']);
            }
        }

        if ($dateTo->equalTo($date)) {
            $calendar->setBlocked($speaker, $date, (bool) $data['blocked'], $request->user());
            // setBlocked does not touch the district — clear it so a freed
            // or blocked day never shows a stale district.
            $speaker->slots()->whereDate('date', $date->toDateString())
                ->update(['district' => null]);
            return $done('ক্যালেন্ডার হালনাগাদ হয়েছে।', $speaker);
        }

        $changed = 0;
        $failed = [];
        for ($day = $date->copy(); $day->lessThanOrEqualTo($dateTo); $day->addDay()) {
            try {
                $calendar->setBlocked($speaker, $day->copy(), (bool) $data['blocked'], $request->user());
                $speaker->slots()->whereDate('date', $day->toDateString())
                    ->update(['district' => null]);
                $changed++;
            } catch (\Illuminate\Validation\ValidationException $e) {
                $failed[] = $day->toDateString().' ('
                    .collect($e->errors())->flatten()->first().')';
            }
        }
        $summary = $changed.'টি দিন '.($data['blocked'] ? 'বন্ধ করা হয়েছে' : 'ফাঁকা করা হয়েছে').'।';
        if ($failed) {
            $summary .= ' '.count($failed).'টি বাদ গেছে — '.implode('; ', array_slice($failed, 0, 10))
                .(count($failed) > 10 ? ' …' : '');
        }

        return $done($summary, $speaker);
    }

    public function importForm(Request $request)
    {
        [$speaker, $redirect] = $this->speakerOrRedirect($request);
        if ($redirect) {
            return $redirect;
        }
        $managedSpeakers = $this->managedSpeakers($request->user());

        return view('speaker.import', compact('speaker', 'managedSpeakers'));
    }

    public function importStore(Request $request, CalendarService $calendar)
    {
        [$speaker, $redirect] = $this->speakerOrRedirect($request);
        if ($redirect) {
            return $redirect;
        }
        $data = $request->validate([
            'dates' => 'required|string|max:10000',
            'district' => 'nullable|string|max:255',
        ]);
        // Strict pre-validation: only real YYYY-MM-DD calendar dates
        // reach the calendar service, so 2026-02-30 can never be
        // silently rolled over to 2 March and 'next Friday' is
        // rejected. Bengali digits are converted and accepted.
        $bnDigits = ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
            '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9'];
        $valid = [];
        $seen = [];
        $skipped = ['invalid' => [], 'past' => [], 'out_of_range' => [], 'duplicate' => []];
        $max = today()->addMonths(24)->endOfMonth();
        foreach (preg_split('/\r\n|\r|\n/', $data['dates']) as $lineNo => $line) {
            foreach (explode(',', $line) as $token) {
                $raw = trim($token);
                if ($raw === '') {
                    continue;
                }
                $label = ($lineNo + 1).' নম্বর লাইন: '.$raw;
                $normalized = strtr($raw, $bnDigits);
                if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $normalized, $m)
                    || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                    $skipped['invalid'][] = $label;
                    continue;
                }
                $date = Carbon::createFromFormat('Y-m-d', $normalized)->startOfDay();
                if ($date->lessThan(today())) {
                    $skipped['past'][] = $label;
                    continue;
                }
                if ($date->greaterThan($max)) {
                    $skipped['out_of_range'][] = $label;
                    continue;
                }
                if (isset($seen[$normalized])) {
                    $skipped['duplicate'][] = $label;
                    continue;
                }
                $seen[$normalized] = true;
                $valid[] = $normalized;
            }
        }
        // Name the conflict dates: a valid date whose slot is
        // already pending/booked/blocked will be skipped by the
        // service, so find those dates before importing.
        $conflictDates = $valid === [] ? [] : $speaker->slots()
            ->where(function ($q) use ($valid) {
                foreach ($valid as $day) {
                    $q->orWhereDate('date', $day);
                }
            })
            ->whereIn('status', ['pending', 'booked', 'blocked'])
            ->orderBy('date')->get()
            ->map(fn ($slot) => $slot->date->toDateString())->all();
        $report = $calendar->importBookedDatesWithReport($speaker, $valid, $data['district'] ?? null, $request->user());
        // Anything the service skipped now is a conflict with an
        // existing booking / request / blocked day.
        $skipped['conflict'] = $conflictDates;
        $skipped['conflict_count'] = $report['skipped'];

        $parts = [$report['imported'] === 0
            ? 'কোনো তারিখ তোলা যায়নি — 0টি বুকড তারিখ ক্যালেন্ডারে তোলা হয়েছে।'
            : $report['imported'].'টি বুকড তারিখ ক্যালেন্ডারে তোলা হয়েছে।'];
        $reasonLabels = [
            'invalid' => 'ভুল ফরম্যাট বা অবাস্তব তারিখ (YYYY-MM-DD লাগবে)',
            'past' => 'অতীতের তারিখ',
            'out_of_range' => 'আগামী ২৪ মাসের বাইরে',
            'duplicate' => 'তালিকায় দ্বৈত',
        ];
        foreach ($reasonLabels as $key => $reason) {
            if ($skipped[$key]) {
                $parts[] = count($skipped[$key]).'টি বাদ — '.$reason.': '
                    .implode('; ', array_slice($skipped[$key], 0, 10))
                    .(count($skipped[$key]) > 10 ? ' …' : '');
            }
        }
        if ($report['skipped']) {
            $parts[] = $report['skipped'].'টি বাদ — ওই দিনে আগে থেকেই বুকিং/অনুরোধ/বন্ধ আছে'
                .($conflictDates
                    ? ': '.implode(', ', array_slice($conflictDates, 0, 10))
                        .(count($conflictDates) > 10 ? ' …' : '')
                    : '')
                .'।';
        }

        // Keep the submitted district + dates in the form so a
        // partially-skipped import can be fixed, not retyped.
        return back()->with('status', implode(' ', $parts))
            ->with('import_report', $skipped)
            ->withInput();
    }

}

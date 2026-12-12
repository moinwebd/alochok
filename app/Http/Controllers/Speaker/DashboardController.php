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
use App\Services\CalendarService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Support\DirectoryRanking;

class DashboardController extends Controller
{
    use ResolvesSpeakerProfile;

    /** Speaker dashboard: calendar month + pending requests. */
    public function index(Request $request)
    {
        if ($redirect = $this->wrongAreaRedirect($request)) {
            return $redirect;
        }

        $user = $request->user();
        // Profile selector for accounts managing more than one
        // profile (own + assisted, or several assisted).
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

        // No profile yet (the normal state right after registering),
        // or a profile still waiting on verification: show where the
        // account stands and what to do next — never a 404.
        if (! $speaker || ! $speaker->verified) {
            $overview = $this->applicationOverview($user, $speaker, $application);
            $activities = $this->recentActivity($user, $speaker);

            return view('speaker.get-started', compact('user', 'speaker', 'application', 'managedSpeakers', 'overview', 'activities'));
        }

        $month = $this->parseMonth($request->input('month'));
        $slots = $speaker->slots()
            ->whereDate('date', '>=', $month->toDateString())
            ->whereDate('date', '<=', $month->copy()->endOfMonth()->toDateString())
            ->get()->keyBy(fn ($s) => $s->date->toDateString());
        $requests = Booking::where('speaker_id', $speaker->id)
            ->where('status', 'requested')->with('organiser')->orderBy('date')->get();
        $upcoming = Booking::where('speaker_id', $speaker->id)
            ->where('status', 'confirmed')->where('date', '>=', today())
            ->orderBy('date')->take(25)->get();
        $questions = $speaker->questions()->with('asker')
            ->whereIn('status', ['pending', 'answered'])->latest()->take(25)->get();
        $publishedQuestions = $speaker->publishedQuestions()->latest()->take(25)->get();
        $importedSlots = $speaker->slots()
            ->where('status', 'booked')->whereNull('booking_id')->where('note', 'imported')
            ->whereDate('date', '>=', today())->orderBy('date')->take(50)->get();

        $summary = $this->dashboardSummary($speaker);
        $completion = $speaker->profileCompletion();
        $activities = $this->recentActivity($user, $speaker);
        // Premium strip placement is guaranteed once the basic
        // quality gate is met; show exactly what is missing.
        $premiumBasicsMissing = $speaker->isPremium()
            ? DirectoryRanking::premiumBasicsMissing($speaker)
            : [];

        return view('speaker.dashboard', compact('user', 'speaker', 'application', 'month', 'slots', 'requests', 'upcoming', 'questions', 'publishedQuestions', 'managedSpeakers', 'importedSlots', 'summary', 'completion', 'activities', 'premiumBasicsMissing'));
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
            'requested' => (clone $bookings)->where('status', 'requested')->count(),
            'completed' => (clone $bookings)->where('status', 'completed')->count(),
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

        return [
            'percent' => $application ? (int) round($stepsDone / count($stepLabels) * 100) : 0,
            'missing' => $application
                ? array_values(array_filter($stepLabels, fn ($label, $field) => ! $application->{$field}, ARRAY_FILTER_USE_BOTH))
                : array_values($stepLabels),
            'status_label' => $statusLabel,
            'status_note' => $application
                ? "যাচাইয়ের চার ধাপের মধ্যে {$stepsDone}টি সম্পন্ন।"
                : 'আবেদন দিয়ে প্রোফাইল তৈরি ও যাচাই শুরু হবে।',
            'action_label' => $application?->status === 'rejected' ? 'আবার আবেদন করুন' : 'যাচাইয়ের আবেদন করুন',
            'action_url' => route('applications.create'),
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
            'chat_message' => 'নতুন চ্যাট বার্তা',
            'verification_approved' => 'আপনার প্রোফাইল যাচাই হয়েছে',
            'verification_rejected' => 'আপনার যাচাই আবেদন বাতিল হয়েছে',
            'question_asked' => 'আপনাকে একটি প্রশ্ন করা হয়েছে',
            'premium_approved' => 'প্রিমিয়াম অনুমোদিত হয়েছে',
            'payment_approved' => 'অগ্রিম পেমেন্ট অনুমোদিত হয়েছে',
            'reminder' => 'অনুষ্ঠানের রিমাইন্ডার',
        ];
        $user->notifications()->latest()->take(5)->get()
            ->each(function ($notification) use ($activities, $notificationLabels) {
                $data = $notification->data ?? [];
                $activities->push([
                    'icon' => 'bell',
                    'title' => $data['title'] ?? ($notificationLabels[$data['type'] ?? ''] ?? 'বিজ্ঞপ্তি'),
                    'meta' => $data['excerpt'] ?? $data['body'] ?? ($data['date'] ?? null),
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
        abort_unless($booking->status === 'confirmed', 422, 'শুধু নিশ্চিত বুকিংয়ে মিটিং লিংক দেওয়া যায়।');

        $data = $request->validate([
            'meeting_link' => 'nullable|url|max:255',
        ]);
        $booking->update(['meeting_link' => $data['meeting_link'] ?? null]);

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
        abort_unless(in_array($booking->status, ['requested', 'confirmed'], true), 422, 'শুধু চলমান বুকিংয়ে অগ্রিম রেকর্ড করা যায়।');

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
            ],
        ], [
            'trx_id.unique' => 'এই TrxID দিয়ে আগেই একটি পেমেন্ট রেকর্ড করা হয়েছে।',
        ]);

        $booking->payments()->create([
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

        return back()->with('status', 'অগ্রিম পেমেন্টের রেকর্ড জমা হয়েছে — অ্যাডমিন TrxID যাচাই করে অনুমোদন করবেন।');
    }

    public function editProfile(Request $request)
    {
        [$speaker, $redirect] = $this->speakerOrRedirect($request);
        if ($redirect) {
            return $redirect;
        }
        $districts = District::with('division')->orderBy('name')->get();

        return view('speaker.edit-profile', compact('speaker', 'districts'));
    }

    public function updateProfile(Request $request)
    {
        [$speaker, $redirect] = $this->speakerOrRedirect($request);
        if ($redirect) {
            return $redirect;
        }

        $topicKeys = array_keys(Speaker::TOPICS_BY_CATEGORY[$speaker->category] ?? Speaker::TOPICS);

        $data = $request->validate([
            'designation' => 'nullable|string|max:255',
            'designation_en' => 'nullable|string|max:255',
            'institution' => 'nullable|string|max:255',
            'experience_years' => 'nullable|integer|min:0|max:80',
            'education_degree' => 'nullable|string|max:255',
            'education_institution' => 'nullable|string|max:255',
            'district_id' => 'nullable|integer|exists:districts,id',
            'bio' => 'nullable|string|max:3000',
            'bio_en' => 'nullable|string|max:3000',
            'topics' => 'nullable|array',
            'topics.*' => 'in:'.implode(',', $topicKeys),
            'fee_type' => 'nullable|in:free,fixed,negotiable',
            'fee_online' => 'nullable|integer|min:0',
            'fee_inperson' => 'nullable|integer|min:0',
            'online_available' => 'nullable|boolean',
            'allow_multiple_per_day' => 'nullable|boolean',
            'demo_video_url' => 'nullable|url|max:255',
            'demo_video_url_2' => 'nullable|url|max:255',
            'demo_audio_url' => 'nullable|url|max:255',
            'facebook_url' => 'nullable|url|max:255',
            'youtube_url' => 'nullable|url|max:255',
            // WhatsApp: shown publicly only when premium + opted in.
            'whatsapp_number' => 'nullable|string|max:20',
            'whatsapp_opt_in' => 'nullable|boolean',
            // Premium-only extra demo slots.
            'demo_video_url_3' => 'nullable|url|max:255',
            'demo_video_url_4' => 'nullable|url|max:255',
            // Photo: ≤200KB, like MadrasaKhoj's rep uploads.
            'photo' => 'nullable|image|mimes:jpeg,png,webp|max:200',
            // Premium-only gallery images (≤200KB each, max 4).
            'gallery_images.*' => 'nullable|image|mimes:jpeg,png,webp|max:200',
            'remove_gallery' => 'nullable|array',
            'remove_gallery.*' => 'string|max:255',
        ]);

        // Topics: the form always submits, so no checkbox ticked
        // means "no topics" — not "keep the old ones".
        $data['topics'] = array_values($data['topics'] ?? []);

        $degree = trim($data['education_degree'] ?? '');
        $eduInstitution = trim($data['education_institution'] ?? '');
        unset($data['education_degree'], $data['education_institution']);
        $data['education'] = ($degree !== '' || $eduInstitution !== '')
            ? [['degree' => $degree ?: null, 'institution' => $eduInstitution ?: null]]
            : null;

        if (array_key_exists('district_id', $data)) {
            $data['division_id'] = $data['district_id']
                ? District::find($data['district_id'])?->division_id
                : null;
        }

        if ($request->hasFile('photo')) {
            $oldPhoto = $speaker->photo_path;
            $data['photo_path'] = $request->file('photo')->store('speakers/'.$speaker->id, 'public');
            if ($oldPhoto && $oldPhoto !== $data['photo_path']) {
                Storage::disk('public')->delete($oldPhoto);
            }
        }
        unset($data['photo']);
        // Extra demo / gallery slots are premium-only: ignore them
        // silently for free profiles so nothing leaks by mistake.
        if (! $speaker->isPremium()) {
            unset($data['demo_video_url_3'], $data['demo_video_url_4']);
        }
        // Gallery removals (premium) happen before additions.
        $removeGallery = $data['remove_gallery'] ?? [];
        unset($data['remove_gallery']);
        if ($removeGallery && $speaker->isPremium()) {
            $kept = array_values(array_diff($speaker->gallery_images ?? [], $removeGallery));
            foreach (array_diff($speaker->gallery_images ?? [], $kept) as $removed) {
                Storage::disk('public')->delete($removed);
            }
            $data['gallery_images'] = $kept;
        }
        if ($request->hasFile('gallery_images') && $speaker->isPremium()) {
            $existing = $data['gallery_images'] ?? ($speaker->gallery_images ?? []);
            foreach ($request->file('gallery_images') as $file) {
                if (count($existing) < 4) {
                    $existing[] = $file->store('speakers/'.$speaker->id.'/gallery', 'public');
                }
            }
            $data['gallery_images'] = $existing;
        } elseif (! isset($data['gallery_images'])) {
            // Not premium (or no new files): never store raw uploads.
            unset($data['gallery_images']);
        }
        $data['online_available'] = $request->boolean('online_available');
        $data['allow_multiple_per_day'] = $request->boolean('allow_multiple_per_day');
        $data['whatsapp_opt_in'] = $request->boolean('whatsapp_opt_in');

        $speaker->update($data);
        ActivityLog::record($request->user(), 'speaker.profile_updated', $speaker);
        return back()->with('status', 'প্রোফাইল হালনাগাদ হয়েছে।');
    }

    /** Block / unblock a day, or bulk-import booked dates. */
    public function blockDay(Request $request, CalendarService $calendar)
    {
        [$speaker, $redirect] = $this->speakerOrRedirect($request);
        if ($redirect) {
            return $redirect;
        }
        $data = $request->validate([
            'date' => 'required|date',
            'blocked' => 'required|boolean',
        ]);
        $calendar->setBlocked($speaker, Carbon::parse($data['date']), (bool) $data['blocked'], $request->user());
        return back()->with('status', 'ক্যালেন্ডার হালনাগাদ হয়েছে।');
    }

    public function importForm(Request $request)
    {
        [$speaker, $redirect] = $this->speakerOrRedirect($request);
        if ($redirect) {
            return $redirect;
        }
        return view('speaker.import', compact('speaker'));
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
        $dates = array_values(array_filter(array_map('trim', preg_split('/[\n,]+/', $data['dates']))));
        $report = $calendar->importBookedDatesWithReport($speaker, $dates, $data['district'] ?? null, $request->user());
        return back()->with('status', $report['imported'].'টি বুকড তারিখ ক্যালেন্ডারে তোলা হয়েছে।'
            .($report['skipped'] ? ' '.$report['skipped'].'টি বাদ গেছে (ভুল তারিখ, ২৪ মাসের বাইরে, দ্বৈত, বা ওই দিনে আগে থেকেই বুকিং/অনুরোধ/বন্ধ আছে)।' : ''));
    }

}

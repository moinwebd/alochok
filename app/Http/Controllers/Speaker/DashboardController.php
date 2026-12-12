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

        // Clamp like the public profile: current month .. +24 months.
        $month = $this->parseMonth($request->input('month'));
        $month = $month->lessThan(today()->startOfMonth())
            ? today()->startOfMonth()
            : ($month->greaterThan(today()->addMonths(24)->startOfMonth())
                ? today()->addMonths(24)->startOfMonth() : $month);
        $slots = $speaker->slots()
            ->whereDate('date', '>=', $month->toDateString())
            ->whereDate('date', '<=', $month->copy()->endOfMonth()->toDateString())
            ->get()->keyBy(fn ($s) => $s->date->toDateString());
        $requests = Booking::where('speaker_id', $speaker->id)
            ->where('status', 'requested')->with('organiser')->orderBy('date')->get();
        $upcomingQuery = Booking::where('speaker_id', $speaker->id)
            ->where('status', 'confirmed')->where('date', '>=', today())
            ->orderBy('date');
        $upcomingTotal = (clone $upcomingQuery)->count();
        $upcoming = $upcomingQuery->take(25)->get();
        // Pending and answered questions are queried separately so a
        // pile of answered ones can never push pending ones out.
        $pendingQuestionsQuery = $speaker->questions()->with('asker')
            ->where('status', 'pending')->latest();
        $pendingQuestionsTotal = (clone $pendingQuestionsQuery)->count();
        $pendingQuestions = $pendingQuestionsQuery->take(50)->get();
        $answeredQuestionsQuery = $speaker->questions()->with('asker')
            ->where('status', 'answered')->latest();
        $answeredQuestionsTotal = (clone $answeredQuestionsQuery)->count();
        $answeredQuestions = $answeredQuestionsQuery->take(25)->get();
        $publishedQuestionsTotal = $speaker->publishedQuestions()->count();
        $publishedQuestions = $speaker->publishedQuestions()->latest()->take(25)->get();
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
            ->whereIn('date', $waitlist->map(fn ($w) => $w->date->toDateString())->all())
            ->get()->keyBy(fn ($s) => $s->date->toDateString())
            ->map(fn ($s) => $s->district);

        $summary = $this->dashboardSummary($speaker);
        $completion = $speaker->profileCompletion();
        $activities = $this->recentActivity($user, $speaker);
        // Premium strip placement is guaranteed once the basic
        // quality gate is met; show exactly what is missing.
        $premiumBasicsMissing = $speaker->isPremium()
            ? DirectoryRanking::premiumBasicsMissing($speaker)
            : [];

        return view('speaker.dashboard', compact('user', 'speaker', 'application', 'month', 'slots', 'requests', 'upcoming', 'upcomingTotal', 'pendingQuestions', 'pendingQuestionsTotal', 'answeredQuestions', 'answeredQuestionsTotal', 'publishedQuestions', 'publishedQuestionsTotal', 'managedSpeakers', 'importedSlots', 'importedSlotsTotal', 'waitlist', 'waitlistDistricts', 'summary', 'completion', 'activities', 'premiumBasicsMissing'));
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
        if ($booking->status !== 'confirmed') {
            return back()->withErrors(['meeting_link' => 'শুধু নিশ্চিত বুকিংয়ে মিটিং লিংক দেওয়া যায়।'])->withInput();
        }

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
        if (! in_array($booking->status, ['requested', 'confirmed'], true)) {
            return back()->withErrors(['amount_bdt' => 'শুধু চলমান বুকিংয়ে অগ্রিম রেকর্ড করা যায়।'])->withInput();
        }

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
        $managedSpeakers = $this->managedSpeakers($request->user());

        return view('speaker.edit-profile', compact('speaker', 'districts', 'managedSpeakers'));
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
            'education_rows' => 'nullable|array|max:10',
            'education_rows.*.degree' => 'nullable|string|max:255',
            'education_rows.*.institution' => 'nullable|string|max:255',
            'district_id' => 'nullable|integer|exists:districts,id',
            'bio' => 'nullable|string|max:3000',
            'bio_en' => 'nullable|string|max:3000',
            'topics' => 'nullable|array',
            'topics.*' => 'in:'.implode(',', $topicKeys),
            'fee_type' => 'nullable|in:free,fixed,negotiable',
            'fee_online' => 'nullable|integer|min:0|max:10000000',
            'fee_inperson' => 'nullable|integer|min:0|max:10000000',
            'online_available' => 'nullable|boolean',
            'allow_multiple_per_day' => 'nullable|boolean',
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
            // Photo: ≤200KB, like MadrasaKhoj's rep uploads.
            'photo' => 'nullable|image|mimes:jpeg,png,webp|max:200',
            'remove_photo' => 'nullable|boolean',
            // Premium-only gallery images (≤200KB each, max 4).
            'gallery_images' => 'nullable|array',
            'gallery_images.*' => 'nullable|image|mimes:jpeg,png,webp|max:200',
            'remove_gallery' => 'nullable|array',
            'remove_gallery.*' => 'string|max:255',
        ]);

        // fee_type is NOT NULL with a DB default: an empty placeholder
        // choice keeps the current value instead of crashing or
        // silently becoming 'free'.
        if (($data['fee_type'] ?? null) === null) {
            unset($data['fee_type']);
        }

        // Topics: the form always submits, so no checkbox ticked
        // means "no topics" — not "keep the old ones".
        $data['topics'] = array_values($data['topics'] ?? []);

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

        if ($request->hasFile('photo')) {
            $oldPhoto = $speaker->photo_path;
            $data['photo_path'] = $request->file('photo')->store('speakers/'.$speaker->id, 'public');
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
                $existing[] = $file->store('speakers/'.$speaker->id.'/gallery', 'public');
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
            'date' => 'required|date_format:Y-m-d',
            'blocked' => 'required|boolean',
        ], [
            'date.date_format' => 'তারিখ সঠিক হতে হবে (YYYY-MM-DD)।',
        ]);
        $date = Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay();
        if ((bool) $data['blocked']) {
            // Blocking only makes sense inside the bookable window.
            // (Unblocking stays unrestricted so stale days can clear.)
            $max = today()->addMonths(24)->endOfMonth();
            if ($date->lessThan(today())) {
                return back()->withErrors(['date' => 'অতীতের তারিখ বন্ধ করা যাবে না — আজ বা আগামী তারিখ বেছে নিন।'])->withInput();
            }
            if ($date->greaterThan($max)) {
                return back()->withErrors(['date' => 'আগামী ২৪ মাসের বাইরের তারিখ বন্ধ করা যাবে না।'])->withInput();
            }
        }
        $calendar->setBlocked($speaker, $date, (bool) $data['blocked'], $request->user());
        // setBlocked does not touch the district — clear it so a freed
        // or blocked day never shows a stale district.
        $speaker->slots()->whereDate('date', $date->toDateString())
            ->update(['district' => null]);
        return back()->with('status', 'ক্যালেন্ডার হালনাগাদ হয়েছে।');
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
        $report = $calendar->importBookedDatesWithReport($speaker, $valid, $data['district'] ?? null, $request->user());
        // Anything the service skipped now is a conflict with an
        // existing booking / request / blocked day.
        $skipped['conflict_count'] = $report['skipped'];

        $parts = [$report['imported'].'টি বুকড তারিখ ক্যালেন্ডারে তোলা হয়েছে।'];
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
            $parts[] = $report['skipped'].'টি বাদ — ওই দিনে আগে থেকেই বুকিং/অনুরোধ/বন্ধ আছে।';
        }

        return back()->with('status', implode(' ', $parts))
            ->with('import_report', $skipped);
    }

}

<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\ChatMessage;
use App\Models\ContactMessage;
use App\Models\PremiumRequest;
use App\Models\Prospect;
use App\Models\Question;
use App\Models\Report;
use App\Models\Review;
use App\Models\Speaker;
use App\Models\User;
use App\Models\VerificationApplication;
use Illuminate\Http\Request;

/**
 * Navigation + badge state for the ONE authenticated dashboard
 * shell shared by speaker, organiser and admin dashboards
 * (Moin, 12 Dec 2026: "sob dashboard eki niyome" — every
 * dashboard in the same system).
 *
 * The menu deliberately maps only to functionality that already
 * exists. There is no standalone calendar, bookings-list, income,
 * payment-history, settings or admin Q&A page in Alochok, so the
 * sidebar uses dashboard section anchors and the real
 * premium/report/admin pages with honest labels instead of
 * inventing destinations. (Admin Q&A moderation lives on the
 * admin blog page, so it has no separate menu item.)
 */
class DashboardContext
{
    private ?Speaker $speaker = null;

    private bool $speakerResolved = false;

    public function __construct(
        private readonly User $user,
        private readonly Request $request,
        private readonly ?string $requestedArea = null,
    ) {}

    public static function fromRequest(Request $request, ?string $requestedArea = null): self
    {
        return new self($request->user(), $request, $requestedArea);
    }

    public function user(): User
    {
        return $this->user;
    }

    /** speaker | organiser | admin */
    public function area(): string
    {
        // An admin keeps the ADMIN shell everywhere — including the
        // shared booking-detail and chat pages, whose views guess an
        // area from the participants. Without this the admin lost
        // the admin menu (and got the wrong logout route) there.
        if ($this->user->isAdmin()) {
            return 'admin';
        }

        if (in_array($this->requestedArea, ['speaker', 'organiser'], true)) {
            return $this->requestedArea;
        }

        $route = $this->request->route()?->getName() ?? '';
        if (str_starts_with($route, 'admin.')) {
            return 'admin';
        }
        if (str_starts_with($route, 'speaker.')) {
            return 'speaker';
        }
        if (str_starts_with($route, 'organiser.')) {
            return 'organiser';
        }

        // Shared pages (chat, notifications, booking detail): an
        // assistant relationship puts the account in the speaker
        // area even when the account role itself is organiser.
        if ($this->user->isSpeaker() || $this->user->isAssistant()
            || $this->user->assistedSpeakers()->exists()) {
            return 'speaker';
        }

        return 'organiser';
    }

    /** The managed profile selected for this account, if any. */
    public function speaker(): ?Speaker
    {
        if ($this->speakerResolved) {
            return $this->speaker;
        }
        $this->speakerResolved = true;

        $managed = $this->managedSpeakers();

        $selectedId = session('managed_speaker_id');
        $this->speaker = $selectedId
            ? ($managed->firstWhere('id', (int) $selectedId) ?? $managed->first())
            : $managed->first();

        return $this->speaker;
    }

    /** Every managed profile (own + assisted), own first. */
    private function managedSpeakers()
    {
        return $this->user->speaker()->get()
            ->concat($this->user->assistedSpeakers()->get())
            ->unique('id')->values();
    }

    public function roleLabel(): string
    {
        return match (true) {
            $this->user->isAdmin() => 'অ্যাডমিন',
            $this->area() === 'speaker' && $this->user->isAssistant() => 'সহকারী অ্যাকাউন্ট',
            $this->area() === 'speaker' && $this->speaker()
                && $this->speaker()->assistant_user_id === $this->user->id => 'সহকারী অ্যাকাউন্ট',
            $this->area() === 'speaker' => 'বক্তা অ্যাকাউন্ট',
            default => 'আয়োজক অ্যাকাউন্ট',
        };
    }

    public function avatarUrl(): ?string
    {
        $speaker = $this->area() === 'speaker' ? $this->speaker() : null;

        return $speaker?->photo_path
            ? \Illuminate\Support\Facades\Storage::url($speaker->photo_path)
            : null;
    }

    public function initial(): string
    {
        $name = trim($this->user->name);

        return $name !== '' ? mb_substr($name, 0, 1) : 'অ';
    }

    public function unreadNotifications(): int
    {
        return $this->user->unreadNotifications()->count();
    }

    /** Every profile this account manages: own + assisted. */
    public function managedSpeakerIds(): array
    {
        return $this->user->speaker()->pluck('id')
            ->concat($this->user->assistedSpeakers()->pluck('id'))
            ->unique()->values()->all();
    }

    public function pendingRequests(): int
    {
        // ALL managed profiles, not just the selected one — a
        // request waiting on another profile must still show.
        $speakerIds = $this->managedSpeakerIds();
        if (! $speakerIds) {
            return 0;
        }

        // Actionable only: a request for a past date or with an
        // expired 72h hold can no longer be confirmed, so it must
        // not inflate the badge.
        return Booking::whereIn('speaker_id', $speakerIds)
            ->where('status', 'requested')
            ->whereDate('date', '>=', today())
            ->where(function ($q) {
                $q->whereNull('hold_expires_at')
                    ->orWhere('hold_expires_at', '>', now());
            })
            ->count();
    }

    /**
     * Unread chat messages for THIS user's side of each thread.
     * Speaker owner and assistant share the speaker side; the
     * organiser has their own. An admin is only an observer, so
     * there is no admin chat badge — a platform-wide unread count
     * would imply messages waiting for the admin personally.
     */
    public function unreadChatMessages(): int
    {
        if ($this->user->isAdmin()) {
            return 0;
        }

        $speakerIds = $this->managedSpeakerIds();

        return ChatMessage::query()
            ->join('chat_threads', 'chat_threads.id', '=', 'chat_messages.thread_id')
            ->join('speakers', 'speakers.id', '=', 'chat_threads.speaker_id')
            ->where(function ($query) use ($speakerIds) {
                // Organiser side: speaker-side messages not yet read
                // by the organiser.
                $query->where(function ($q) {
                    $q->where('chat_threads.organiser_id', $this->user->id)
                        ->whereColumn('chat_messages.user_id', '!=', 'chat_threads.organiser_id')
                        ->whereNull('chat_messages.organiser_read_at');
                });
                // Speaker side: messages from OUTSIDE the speaker
                // side (organiser AND admin) not yet read by the
                // speaker/assistant. Owner/assistant messages are
                // the shared side's own, so they never count.
                if ($speakerIds) {
                    $query->orWhere(function ($q) use ($speakerIds) {
                        $q->whereIn('chat_threads.speaker_id', $speakerIds)
                            ->whereColumn('chat_messages.user_id', '!=', 'speakers.user_id')
                            ->where(function ($q2) {
                                $q2->whereNull('speakers.assistant_user_id')
                                    ->orWhereColumn('chat_messages.user_id', '!=', 'speakers.assistant_user_id');
                            })
                            ->whereNull('chat_messages.speaker_read_at');
                    });
                }
            })
            ->count();
    }

    /** Real organiser activity: bookings, waitlist or questions. */
    public function hasOrganiserActivity(): bool
    {
        return Booking::where('organiser_id', $this->user->id)->exists()
            || \App\Models\WaitlistEntry::where('organiser_id', $this->user->id)->exists()
            || \App\Models\Question::where('asker_id', $this->user->id)->exists();
    }

    /**
     * Can this account actually enter the speaker area? Mirrors
     * the speaker dashboard's own access rule (speaker/assistant
     * role, or an assistant assignment) so the switcher never
     * links into a redirect loop.
     */
    public function canUseSpeakerArea(): bool
    {
        return ! $this->user->isAdmin()
            && ($this->user->isSpeaker() || $this->user->isAssistant()
                || $this->user->assistedSpeakers()->exists());
    }

    /**
     * Dual-role switcher links for the sidebar/topbar: a speaker
     * who also organises, an organiser who assists a speaker, etc.
     * Determined from real data, never from role alone.
     *
     * @return array<int, array{label: string, href: string}>
     */
    public function switcherLinks(): array
    {
        if ($this->user->isAdmin()) {
            return [];
        }

        $links = [];
        if ($this->area() !== 'organiser' && $this->hasOrganiserActivity()) {
            $links[] = ['label' => 'আয়োজক ড্যাশবোর্ড', 'href' => route('organiser.dashboard')];
        }
        if ($this->area() !== 'speaker' && $this->canUseSpeakerArea()
            && ($this->managedSpeakerIds() || $this->user->isSpeaker() || $this->user->isAssistant())) {
            $links[] = ['label' => 'বক্তা ড্যাশবোর্ড', 'href' => route('speaker.dashboard')];
        }

        return $links;
    }

    /**
     * Sidebar sections. Every href is a real route or a real
     * section anchor on the speaker dashboard.
     *
     * @return array<int, array{label: string, items: array<int, array<string, mixed>>}>
     */
    public function menu(): array
    {
        $route = $this->request->route()?->getName() ?? '';
        $notifications = $this->unreadNotifications();
        $chat = $this->unreadChatMessages();

        if ($this->area() === 'admin') {
            return [
                ['label' => 'প্রধান মেনু', 'items' => [
                    $this->item('ড্যাশবোর্ড', route('admin.dashboard'), 'dashboard', $route === 'admin.dashboard'),
                    $this->item('যাচাই কেন্দ্র', route('admin.verification.index'), 'badge', str_starts_with($route, 'admin.verification.'), VerificationApplication::pending()->count(), 'admin-verification'),
                    $this->item('বক্তা', route('admin.speakers.index'), 'users', str_starts_with($route, 'admin.speakers.')),
                    $this->item('প্রার্থী তালিকা', route('admin.prospects.index'), 'user-search', str_starts_with($route, 'admin.prospects.'), Prospect::where('status', 'not_contacted')->count(), 'admin-prospects'),
                    $this->item('বুকিং', route('admin.bookings.index'), 'calendar-check', str_starts_with($route, 'admin.bookings.') || $route === 'bookings.show', Booking::where('status', 'requested')->count(), 'admin-bookings'),
                    $this->item('চ্যাট', route('chat.index'), 'chat', str_starts_with($route, 'chat.'), $chat, 'chat'),
                    $this->item('বিজ্ঞপ্তি', route('notifications.index'), 'bell', $route === 'notifications.index', $notifications, 'notifications'),
                ]],
                ['label' => 'ব্যবস্থাপনা', 'items' => [
                    $this->item('রিভিউ', route('admin.reviews.index'), 'star', str_starts_with($route, 'admin.reviews.'), Review::where('status', 'pending')->count(), 'admin-reviews'),
                    $this->item('রিপোর্ট', route('admin.reports.index'), 'flag', str_starts_with($route, 'admin.reports.'), Report::where('status', 'pending')->count(), 'admin-reports'),
                    $this->item('যোগাযোগ বার্তা', route('admin.contact.index'), 'mail', str_starts_with($route, 'admin.contact.'), ContactMessage::whereNull('read_at')->count(), 'admin-contact'),
                    // Q&A moderation lives on the admin blog page;
                    // link straight to its section. Badge = answered
                    // questions awaiting the publish decision.
                    $this->item('প্রশ্নোত্তর', route('admin.blog.index').'#proshnottor', 'help', str_starts_with($route, 'admin.questions.'), Question::where('status', 'answered')->count(), 'admin-qa'),
                ]],
                ['label' => 'কনটেন্ট', 'items' => [
                    $this->item('ব্লগ', route('admin.blog.index'), 'blog', str_starts_with($route, 'admin.blog.')),
                ]],
                ['label' => 'আর্থিক', 'items' => [
                    $this->item('প্রিমিয়াম', route('admin.premium.requests'), 'premium', $route === 'admin.premium.requests' || $route === 'admin.premium.approve' || $route === 'admin.premium.reject', PremiumRequest::pending()->count(), 'admin-premium'),
                    $this->item('প্রিমিয়াম প্ল্যান', route('admin.premium.plans'), 'crown', str_starts_with($route, 'admin.premium.plans')),
                    $this->item('পেমেন্ট', route('admin.payments.index'), 'wallet', str_starts_with($route, 'admin.payments.'), BookingPayment::pending()->count(), 'admin-payments'),
                ]],
                ['label' => 'সিস্টেম', 'items' => [
                    $this->item('ব্যবহারকারী', route('admin.users.index'), 'users', str_starts_with($route, 'admin.users.')),
                    $this->item('কার্যক্রম লগ', route('admin.activity.index'), 'activity', str_starts_with($route, 'admin.activity.')),
                    $this->item('ওয়েবসাইট দেখুন', route('home'), 'globe', false),
                ]],
            ];
        }

        if ($this->area() === 'organiser') {
            return [
                ['label' => 'প্রধান মেনু', 'items' => [
                    $this->item('ড্যাশবোর্ড', route('organiser.dashboard'), 'dashboard', $route === 'organiser.dashboard' || $route === 'bookings.show'),
                    $this->item('চ্যাট', route('chat.index'), 'chat', str_starts_with($route, 'chat.'), $chat, 'chat'),
                    $this->item('বিজ্ঞপ্তি', route('notifications.index'), 'bell', $route === 'notifications.index', $notifications, 'notifications'),
                ]],
                ['label' => 'অ্যাকাউন্ট', 'items' => [
                    $this->item('সাহায্য ও সাপোর্ট', route('contact'), 'support', $route === 'contact'),
                    $this->item('ওয়েবসাইট দেখুন', route('home'), 'globe', false),
                ]],
            ];
        }

        $dashboard = route('speaker.dashboard');
        $selected = $this->speaker();
        $managed = $this->managedSpeakers();
        $hasProfile = $managed->isNotEmpty();

        // The booking calendar is its own page, live only for a
        // verified profile. When the selected profile is
        // unverified but another managed profile IS verified, point
        // at that profile's calendar (speaker_id selects it); with
        // no verified profile at all the calendar would only
        // bounce back, so point at the dashboard itself, which
        // explains the get-started state.
        $calendarBase = route('speaker.calendar');
        if (! ($selected && $selected->verified)
            && $verified = $managed->firstWhere('verified', true)) {
            $calendarBase = route('speaker.calendar', ['speaker_id' => $verified->id]);
        }
        $calendarLive = $selected && $selected->verified
            || $managed->contains(fn ($profile) => $profile->verified);

        // With no managed profile at all, profile / import /
        // premium / report pages only bounce back to the
        // get-started dashboard — dead loops, so omit them (and
        // the now-empty financial section).
        $mainItems = [
            $this->item('ড্যাশবোর্ড', $dashboard, 'dashboard', $route === 'speaker.dashboard', 0, null, 'dashboard'),
        ];
        if ($hasProfile) {
            $mainItems[] = $this->item('আমার প্রোফাইল', route('speaker.profile.edit'), 'profile', $route === 'speaker.profile.edit');
        }
        $mainItems[] = $this->item('বুকিং ক্যালেন্ডার', $calendarLive ? $calendarBase : $dashboard, 'calendar', $route === 'speaker.calendar', 0, null, 'calendar');
        $mainItems[] = $this->item('বুকিং অনুরোধ', $calendarLive ? $calendarBase.'#requests' : $dashboard, 'inbox', $route === 'bookings.show', $this->pendingRequests(), 'requests', 'requests');
        if ($hasProfile) {
            $mainItems[] = $this->item('তারিখ আমদানি', route('speaker.import'), 'upload', $route === 'speaker.import');
        }
        $mainItems[] = $this->item('চ্যাট', route('chat.index'), 'chat', str_starts_with($route, 'chat.'), $chat, 'chat');
        $mainItems[] = $this->item('বিজ্ঞপ্তি', route('notifications.index'), 'bell', $route === 'notifications.index', $notifications, 'notifications');

        $sections = [
            ['label' => 'প্রধান মেনু', 'items' => $mainItems],
        ];
        // Assistants do not buy premium or see payment reports
        // (audit H7) — hide the financial section for a profile
        // this account only assists.
        if ($hasProfile && ! ($selected && $this->user->assistsSpeaker($selected))) {
            $sections[] = ['label' => 'আর্থিক', 'items' => [
                $this->item('প্রিমিয়াম ও পেমেন্ট', route('speaker.premium.index'), 'premium', $route === 'speaker.premium.index'),
                $this->item('মাসের রিপোর্ট', route('speaker.premium.report'), 'report', $route === 'speaker.premium.report'),
            ]];
        }
        $sections[] = ['label' => 'অ্যাকাউন্ট', 'items' => [
            $this->item('সাহায্য ও সাপোর্ট', route('contact'), 'support', $route === 'contact'),
            $this->item('ওয়েবসাইট দেখুন', route('home'), 'globe', false),
        ]];

        return $sections;
    }

    private function item(
        string $label,
        string $href,
        string $icon,
        bool $active,
        int $badge = 0,
        ?string $badgeKey = null,
        ?string $navKey = null,
    ): array {
        return compact('label', 'href', 'icon', 'active', 'badge', 'badgeKey', 'navKey');
    }
}

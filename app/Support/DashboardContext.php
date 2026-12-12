<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\ChatMessage;
use App\Models\ContactMessage;
use App\Models\PremiumRequest;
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
        if (in_array($this->requestedArea, ['speaker', 'organiser', 'admin'], true)) {
            return $this->requestedArea;
        }

        if ($this->user->isAdmin()) {
            return 'admin';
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

        $managed = $this->user->speaker()->get()
            ->concat($this->user->assistedSpeakers()->get())
            ->unique('id')->values();

        $selectedId = session('managed_speaker_id');
        $this->speaker = $selectedId
            ? ($managed->firstWhere('id', (int) $selectedId) ?? $managed->first())
            : $managed->first();

        return $this->speaker;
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

    public function pendingRequests(): int
    {
        $speaker = $this->speaker();
        if (! $speaker) {
            return 0;
        }

        return Booking::where('speaker_id', $speaker->id)
            ->where('status', 'requested')->count();
    }

    public function unreadChatMessages(): int
    {
        $speakerIds = $this->user->speaker()->pluck('id')
            ->concat($this->user->assistedSpeakers()->pluck('id'))
            ->unique()->all();

        return ChatMessage::query()
            ->where('user_id', '!=', $this->user->id)
            ->whereNull('read_at')
            ->whereHas('thread', function ($query) use ($speakerIds) {
                $query->where('organiser_id', $this->user->id);
                if ($speakerIds) {
                    $query->orWhereIn('speaker_id', $speakerIds);
                }
                if ($this->user->isAdmin()) {
                    $query->orWhereNotNull('id');
                }
            })
            ->count();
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
                    $this->item('প্রার্থী তালিকা', route('admin.prospects.index'), 'user-search', str_starts_with($route, 'admin.prospects.')),
                    $this->item('বুকিং', route('admin.bookings.index'), 'calendar-check', str_starts_with($route, 'admin.bookings.'), Booking::where('status', 'requested')->count(), 'admin-bookings'),
                    $this->item('চ্যাট', route('chat.index'), 'chat', str_starts_with($route, 'chat.'), $chat, 'chat'),
                    $this->item('বিজ্ঞপ্তি', route('notifications.index'), 'bell', $route === 'notifications.index', $notifications, 'notifications'),
                ]],
                ['label' => 'মডারেশন', 'items' => [
                    $this->item('রিভিউ', route('admin.reviews.index'), 'star', str_starts_with($route, 'admin.reviews.'), Review::where('status', 'pending')->count(), 'admin-reviews'),
                    $this->item('রিপোর্ট', route('admin.reports.index'), 'flag', str_starts_with($route, 'admin.reports.'), Report::where('status', 'pending')->count(), 'admin-reports'),
                    $this->item('ব্লগ', route('admin.blog.index'), 'blog', str_starts_with($route, 'admin.blog.') || str_starts_with($route, 'admin.questions.')),
                    $this->item('যোগাযোগ বার্তা', route('admin.contact.index'), 'mail', str_starts_with($route, 'admin.contact.'), ContactMessage::whereNull('read_at')->count(), 'admin-contact'),
                ]],
                ['label' => 'আর্থিক', 'items' => [
                    $this->item('প্রিমিয়াম', route('admin.premium.requests'), 'premium', $route === 'admin.premium.requests' || $route === 'admin.premium.approve' || $route === 'admin.premium.reject', PremiumRequest::pending()->count(), 'admin-premium'),
                    $this->item('প্রিমিয়াম প্ল্যান', route('admin.premium.plans'), 'crown', str_starts_with($route, 'admin.premium.plans')),
                    $this->item('পেমেন্ট', route('admin.payments.index'), 'wallet', str_starts_with($route, 'admin.payments.'), BookingPayment::pending()->count(), 'admin-payments'),
                ]],
                ['label' => 'অ্যাকাউন্ট', 'items' => [
                    $this->item('কার্যক্রম লগ', route('admin.activity.index'), 'activity', str_starts_with($route, 'admin.activity.')),
                    $this->item('ওয়েবসাইট দেখুন', route('home'), 'globe', false),
                ]],
            ];
        }

        if ($this->area() === 'organiser') {
            return [
                ['label' => 'প্রধান মেনু', 'items' => [
                    $this->item('ড্যাশবোর্ড', route('organiser.dashboard'), 'dashboard', $route === 'organiser.dashboard'),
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

        return [
            ['label' => 'প্রধান মেনু', 'items' => [
                $this->item('ড্যাশবোর্ড', $dashboard, 'dashboard', $route === 'speaker.dashboard', 0, null, 'dashboard'),
                $this->item('আমার প্রোফাইল', route('speaker.profile.edit'), 'profile', $route === 'speaker.profile.edit'),
                $this->item('ক্যালেন্ডার', $dashboard.'#calendar', 'calendar', false, 0, null, 'calendar'),
                $this->item('বুকিং অনুরোধ', $dashboard.'#requests', 'inbox', false, $this->pendingRequests(), 'requests', 'requests'),
                $this->item('তারিখ আমদানি', route('speaker.import'), 'upload', $route === 'speaker.import'),
                $this->item('চ্যাট', route('chat.index'), 'chat', str_starts_with($route, 'chat.'), $chat, 'chat'),
                $this->item('বিজ্ঞপ্তি', route('notifications.index'), 'bell', $route === 'notifications.index', $notifications, 'notifications'),
            ]],
            ['label' => 'আর্থিক', 'items' => [
                $this->item('প্রিমিয়াম ও পেমেন্ট', route('speaker.premium.index'), 'premium', $route === 'speaker.premium.index'),
                $this->item('মাসের রিপোর্ট', route('speaker.premium.report'), 'report', $route === 'speaker.premium.report'),
            ]],
            ['label' => 'অ্যাকাউন্ট', 'items' => [
                $this->item('সাহায্য ও সাপোর্ট', route('contact'), 'support', $route === 'contact'),
                $this->item('ওয়েবসাইট দেখুন', route('home'), 'globe', false),
            ]],
        ];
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

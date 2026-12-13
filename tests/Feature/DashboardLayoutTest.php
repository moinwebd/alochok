<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ChatThread;
use App\Models\ContactMessage;
use App\Models\PremiumRequest;
use App\Models\Speaker;
use App\Models\User;
use App\Models\VerificationApplication;
use Illuminate\Support\Str;

/**
 * Moin, 12 Dec 2026 (21:07): the professional dashboard sidebar is
 * back — ONE consistent sidebar system for every dashboard
 * ("sob dashboard eki niyome"): speaker, organiser and admin all
 * use the same shell with role-based menus. Public pages keep the
 * restored public header/footer untouched. Overview improvements
 * (summary cards, profile completion, recent activity, get-started
 * status, quick actions) live inside the shell.
 */
class DashboardLayoutTest extends AlochokTestCase
{
    private function booking(Speaker $speaker, User $organiser, string $status, int $daysFromNow): Booking
    {
        return Booking::create([
            'speaker_id' => $speaker->id,
            'organiser_id' => $organiser->id,
            'date' => now()->addDays($daysFromNow)->toDateString(),
            'status' => $status,
            'district' => 'ঢাকা',
        ]);
    }

    public function test_speaker_dashboard_uses_sidebar_shell_with_speaker_menu(): void
    {
        $speaker = $this->publishedSpeaker();

        $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()
            // Sidebar shell, no public top header on dashboard pages.
            ->assertSee('data-dashboard-shell', false)
            ->assertSee('data-dashboard-sidebar', false)
            ->assertDontSee('data-site-header', false)
            // Speaker menu: only real routes, honest labels, no settings.
            ->assertSee('আমার প্রোফাইল')
            ->assertSee('ক্যালেন্ডার')
            ->assertSee('বুকিং অনুরোধ')
            ->assertSee('তারিখ আমদানি')
            ->assertSee('প্রিমিয়াম ও পেমেন্ট')
            ->assertSee('মাসের রিপোর্ট')
            ->assertSee('সাহায্য ও সাপোর্ট')
            ->assertSee('ওয়েবসাইট দেখুন')
            ->assertDontSee('সেটিংস')
            ->assertDontSee('আয় ও পেমেন্ট')
            ->assertDontSee('পেমেন্ট ইতিহাস')
            ->assertSee('স্বাগতম, পরীক্ষা বক্তা')
            ->assertSee('আপনার বক্তা অ্যাকাউন্টের সারসংক্ষেপ এখানে')
            // Sidebar/topbar keep chat / notifications / logout.
            ->assertSee('চ্যাট')
            ->assertSee('বিজ্ঞপ্তি')
            ->assertSee('লগআউট')
            // Calendar/requests moved to their own page; the
            // dashboard links there instead of duplicating them.
            ->assertDontSee('id="calendar"', false)
            ->assertDontSee('id="requests"', false)
            ->assertSee(route('speaker.calendar'), false);
    }

    public function test_header_nav_labels_never_wrap(): void
    {
        $speaker = $this->publishedSpeaker();

        // Public pages keep the restored public header even when
        // logged in; dashboard pages use the sidebar shell instead.
        $html = $this->actingAs($speaker->user)->get(route('home'))
            ->assertOk()->getContent();

        // Previous header restored (Moin, 12 Dec 2026): max-w-6xl
        // container, nav from lg, chat from sm, hamburger below lg
        // only — with the no-wrap fix kept. Brand is the uploaded
        // logo image since 13 Dec 2026.
        $this->assertStringContainsString('max-w-6xl flex-nowrap', $html);
        $this->assertStringContainsString('hidden shrink-0 items-center gap-0.5 lg:flex', $html);
        $this->assertStringContainsString('images/logo.png', $html);
        $this->assertMatchesRegularExpression(
            '/href="[^"]*\/chat" class="btn-outline btn-sm hidden sm:inline-block"/',
            $html
        );
        $this->assertStringContainsString('data-nav-toggle', $html);
        $this->assertStringContainsString('btn-outline btn-sm nav-toggle lg:hidden', $html);
        $this->assertStringNotContainsString('xl:flex', $html);
        $this->assertStringNotContainsString('2xl:inline-block', $html);
        $this->assertStringNotContainsString('max-w-7xl', $html);

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertMatchesRegularExpression('/\.nav-link \{[^}]*whitespace-nowrap/', $css);
        $this->assertStringContainsString('.site-header .btn-outline', $css);
        // lg-range tightening so the logged-in header fits on one line.
        $this->assertStringContainsString('@media (min-width: 1024px) and (max-width: 1279.98px)', $css);
    }

    public function test_dashboard_quick_action_row_is_restored(): void
    {
        $speaker = $this->publishedSpeaker();

        $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('প্রোফাইল সম্পাদনা')
            ->assertSee('প্রিমিয়াম প্রোফাইল')
            ->assertSee('মাসের রিপোর্ট')
            ->assertSee('পুরোনো শিডিউল তুলুন')
            ->assertSee('পাবলিক প্রোফাইল দেখুন');
    }

    public function test_summary_cards_count_real_bookings(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $this->booking($speaker, $organiser, 'requested', 10);
        $this->booking($speaker, $organiser, 'requested', 12);
        $this->booking($speaker, $organiser, 'confirmed', 20);   // pending (upcoming)
        $this->booking($speaker, $organiser, 'confirmed', -5);   // past confirmed — not pending
        $this->booking($speaker, $organiser, 'completed', -30);
        $this->booking($speaker, $organiser, 'cancelled', 15);

        $html = $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()->getContent();

        foreach (['total' => 6, 'requested' => 2, 'completed' => 1, 'pending' => 1] as $key => $value) {
            $this->assertMatchesRegularExpression(
                '/data-summary="'.$key.'"[^>]*>.*?<span class="mt-0\.5 block text-3xl[^"]*">'.$value.'<\/span>/s',
                $html,
                "summary card {$key} should show {$value}"
            );
        }
    }

    public function test_profile_completion_percentage_and_missing_list(): void
    {
        // publishedSpeaker() fills designation, topics, fee_type and
        // verified — 4 of the 12 checked fields.
        $speaker = $this->publishedSpeaker();
        $completion = $speaker->profileCompletion();
        $this->assertSame(33, $completion['percent']);
        $this->assertSame(4, $completion['done']);
        $this->assertSame(12, $completion['total']);
        $this->assertContains('প্রোফাইল ছবি', $completion['missing']);
        $this->assertContains('সংক্ষিপ্ত জীবনী', $completion['missing']);
        $this->assertNotContains('পদবি', $completion['missing']);

        $speaker->update([
            'photo_path' => 'speakers/x/photo.jpg',
            'institution' => 'নমুনা মাদ্রাসা',
            'bio' => 'সংক্ষিপ্ত জীবনী।',
            'education' => [['degree' => 'কামিল', 'institution' => 'নমুনা জামিয়া']],
            'experience_years' => 10,
            'demo_video_url' => 'https://example.com/demo',
            'facebook_url' => 'https://facebook.com/example',
        ]);
        // Only district remains missing now: 11/12.
        $this->assertSame(92, $speaker->fresh()->profileCompletion()['percent']);
        $this->assertSame(['জেলা'], $speaker->fresh()->profileCompletion()['missing']);

        $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('data-profile-completion', false)
            ->assertSee('92%')
            ->assertSee('যাচাই অবস্থা')
            ->assertSee('প্রোফাইল হালনাগাদ করুন');
    }

    public function test_shell_shows_unread_notification_count(): void
    {
        $speaker = $this->publishedSpeaker();

        foreach (range(1, 4) as $i) {
            $speaker->user->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => 'App\\Notifications\\DecisionNotification',
                'data' => ['type' => 'booking_requested'],
            ]);
        }

        $html = $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()->getContent();

        // Sidebar + topbar badges show the real unread count.
        $this->assertMatchesRegularExpression('/data-badge="notifications"[^>]*>4</', $html);
    }

    public function test_recent_activity_shows_real_records_and_empty_state(): void
    {
        $speaker = $this->publishedSpeaker();

        $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('data-recent-activity', false)
            ->assertSee('এখনো কোনো কার্যক্রম নেই');

        $organiser = $this->organiser();
        $organiser->update(['name' => 'কার্যক্রম আয়োজক']);
        $this->booking($speaker, $organiser, 'requested', 10);

        $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('নতুন বুকিং অনুরোধ — কার্যক্রম আয়োজক');
    }

    public function test_get_started_dashboard_uses_shell_and_application_status_not_fake_stats(): void
    {
        $user = $this->speakerUser();

        $this->actingAs($user)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('data-dashboard-shell', false)
            ->assertDontSee('data-site-header', false)
            ->assertSee('স্বাগতম, '.$user->name)
            ->assertSee('data-profile-completion', false)
            ->assertSee('যাচাই অবস্থা')
            ->assertSee('আবেদন বাকি')
            ->assertSee('0%')
            // No booking statistics before a profile exists.
            ->assertDontSee('data-summary=', false)
            ->assertDontSee('মোট বুকিং');
    }

    public function test_organiser_and_assistant_dashboards_render_in_shell_with_role_menus(): void
    {
        $organiser = $this->organiser();

        $this->actingAs($organiser)->get(route('organiser.dashboard'))
            ->assertOk()
            ->assertSee('data-dashboard-shell', false)
            ->assertDontSee('data-site-header', false)
            ->assertSee('আমার বুকিং')
            // Organiser menu never shows speaker-only items.
            ->assertDontSee('আমার প্রোফাইল')
            ->assertDontSee('প্রিমিয়াম ও পেমেন্ট')
            ->assertDontSee('তারিখ আমদানি')
            ->assertDontSee('সেটিংস');

        $speaker = $this->publishedSpeaker();
        $assistant = User::factory()->create(['role' => 'assistant', 'name' => 'সহকারী ব্যক্তি']);
        $speaker->update(['assistant_user_id' => $assistant->id]);

        $this->actingAs($assistant)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('data-dashboard-shell', false)
            ->assertDontSee('data-site-header', false)
            ->assertSee('স্বাগতম, পরীক্ষা বক্তা')
            // Assistant sees the managed speaker's menu.
            ->assertSee('আমার প্রোফাইল')
            ->assertSee('সহকারী অ্যাকাউন্ট');
    }

    public function test_all_dashboard_area_pages_use_shell(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $booking = $this->booking($speaker, $organiser, 'confirmed', 20);
        $thread = ChatThread::create([
            'speaker_id' => $speaker->id,
            'organiser_id' => $organiser->id,
            'subject' => 'বুকিং',
            'last_message_at' => now(),
        ]);

        foreach ([
            route('speaker.profile.edit'),
            route('speaker.import'),
            route('speaker.premium.index'),
            route('speaker.premium.report'),
            route('chat.index'),
            route('chat.show', $thread),
            route('notifications.index'),
            route('bookings.show', $booking),
        ] as $url) {
            $this->actingAs($speaker->user)->get($url)
                ->assertOk()
                ->assertSee('data-dashboard-shell', false)
                ->assertDontSee('data-site-header', false);
        }

        foreach ([
            route('organiser.dashboard'),
            route('chat.index'),
            route('chat.show', $thread),
            route('notifications.index'),
            route('bookings.show', $booking),
        ] as $url) {
            $this->actingAs($organiser)->get($url)
                ->assertOk()
                ->assertSee('data-dashboard-shell', false)
                ->assertDontSee('data-site-header', false);
        }
    }

    public function test_public_pages_keep_public_header(): void
    {
        foreach ([route('home'), route('speakers.index'), route('blog.index')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertDontSee('data-dashboard-shell', false)
                ->assertSee('data-site-header', false);
        }
    }

    public function test_admin_dashboard_uses_same_shell_with_admin_menu_and_badges(): void
    {
        $admin = $this->admin();
        $speaker = $this->publishedSpeaker();
        VerificationApplication::create([
            'speaker_id' => $speaker->id, 'user_id' => $speaker->user_id,
            'status' => 'pending', 'step_identity' => true,
        ]);
        PremiumRequest::create([
            'speaker_id' => $speaker->id,
            'premium_plan_id' => $this->premiumPlan()->id,
            'user_id' => $speaker->user_id,
            'status' => 'pending',
            'payment_method' => 'bkash',
            'trx_id' => 'SHELL-ADMIN-1',
        ]);
        ContactMessage::create([
            'name' => 'পরীক্ষা', 'email' => 'test@example.com', 'message' => 'হ্যালো',
        ]);

        $html = $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-dashboard-shell', false)
            ->assertSee('data-dashboard-sidebar', false)
            ->assertDontSee('data-site-header', false)
            // Same shell, admin menu mapped to existing admin routes.
            ->assertSee('যাচাই কেন্দ্র')
            ->assertSee('প্রার্থী তালিকা')
            ->assertSee('যোগাযোগ বার্তা')
            ->assertSee('কার্যক্রম লগ')
            ->assertSee('প্রিমিয়াম প্ল্যান')
            ->assertDontSee('সেটিংস')
            ->getContent();

        // Real pending/unread counts as badges.
        foreach (['admin-verification', 'admin-premium', 'admin-contact'] as $key) {
            $this->assertMatchesRegularExpression(
                '/data-badge="'.$key.'"[^>]*>1</', $html, "badge {$key} should show 1"
            );
        }

        // Every admin page renders inside the same shell.
        foreach ([
            route('admin.verification.index'),
            route('admin.speakers.index'),
            route('admin.prospects.index'),
            route('admin.bookings.index'),
            route('admin.reviews.index'),
            route('admin.reports.index'),
            route('admin.blog.index'),
            route('admin.premium.requests'),
            route('admin.premium.plans'),
            route('admin.payments.index'),
            route('admin.contact.index'),
            route('admin.activity.index'),
        ] as $url) {
            $this->actingAs($admin)->get($url)
                ->assertOk()
                ->assertSee('data-dashboard-shell', false)
                ->assertDontSee('data-site-header', false);
        }
    }

    public function test_existing_dashboard_actions_still_work(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $booking = $this->booking($speaker, $organiser, 'requested', 10);
        // The slot the calendar service would have held.
        $speaker->slots()->create([
            'date' => $booking->date->toDateString(),
            'status' => 'pending',
            'booking_id' => $booking->id,
        ]);

        $this->actingAs($speaker->user)
            ->post(route('speaker.bookings.confirm', $booking))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('confirmed', $booking->fresh()->status);
    }
}

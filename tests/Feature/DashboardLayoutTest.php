<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ChatThread;
use App\Models\Speaker;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Moin's 12 Dec 2026 correction: the dashboard sidebar is removed and
 * the authenticated area returns to the previous top-header layout.
 * The overview improvements built inside it (summary cards, profile
 * completion, recent activity, get-started status) stay.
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

    public function test_speaker_dashboard_uses_previous_top_header_layout_without_sidebar(): void
    {
        $speaker = $this->publishedSpeaker();

        $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()
            // Previous public top header, no sidebar shell anywhere.
            ->assertSee('data-site-header', false)
            ->assertDontSee('data-dashboard-shell', false)
            ->assertDontSee('data-dashboard-sidebar', false)
            ->assertDontSee('dashboard-sidebar', false)
            ->assertSee('স্বাগতম, পরীক্ষা বক্তা')
            ->assertSee('আপনার বক্তা অ্যাকাউন্টের কার্যক্রম এখানে পরিচালনা করুন')
            // Header keeps chat / notifications / dashboard / logout.
            ->assertSee('চ্যাট')
            ->assertSee('বিজ্ঞপ্তি')
            ->assertSee('লগআউট')
            // Dashboard sections and anchors remain.
            ->assertSee('id="calendar"', false)
            ->assertSee('id="requests"', false);
    }

    public function test_header_nav_labels_never_wrap(): void
    {
        $speaker = $this->publishedSpeaker();

        $html = $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()->getContent();

        // Previous header restored (Moin, 12 Dec 2026): max-w-6xl
        // container, nav from lg, chat from sm, ALOCHOK from sm,
        // hamburger below lg only — with the no-wrap fix kept.
        $this->assertStringContainsString('max-w-6xl flex-nowrap', $html);
        $this->assertStringContainsString('hidden shrink-0 items-center gap-0.5 lg:flex', $html);
        $this->assertStringContainsString('logo-english hidden sm:inline', $html);
        $this->assertMatchesRegularExpression(
            '/href="[^"]*\/chat" class="btn-outline btn-sm hidden sm:inline-block"/',
            $html
        );
        $this->assertStringContainsString('data-nav-toggle', $html);
        $this->assertStringContainsString('btn-outline btn-sm lg:hidden', $html);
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

    public function test_header_shows_unread_notification_count(): void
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

        $this->assertMatchesRegularExpression('/বিজ্ঞপ্তি\s+\(4\)/', $html);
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

    public function test_get_started_dashboard_uses_old_layout_and_application_status_not_fake_stats(): void
    {
        $user = $this->speakerUser();

        $this->actingAs($user)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('data-site-header', false)
            ->assertDontSee('data-dashboard-shell', false)
            ->assertSee('স্বাগতম, '.$user->name)
            ->assertSee('data-profile-completion', false)
            ->assertSee('যাচাই অবস্থা')
            ->assertSee('আবেদন বাকি')
            ->assertSee('0%')
            // No booking statistics before a profile exists.
            ->assertDontSee('data-summary=', false)
            ->assertDontSee('মোট বুকিং');
    }

    public function test_organiser_and_assistant_dashboards_render_in_old_layout(): void
    {
        $organiser = $this->organiser();

        $this->actingAs($organiser)->get(route('organiser.dashboard'))
            ->assertOk()
            ->assertSee('data-site-header', false)
            ->assertDontSee('data-dashboard-shell', false)
            ->assertSee('আমার বুকিং');

        $speaker = $this->publishedSpeaker();
        $assistant = User::factory()->create(['role' => 'assistant', 'name' => 'সহকারী ব্যক্তি']);
        $speaker->update(['assistant_user_id' => $assistant->id]);

        $this->actingAs($assistant)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('data-site-header', false)
            ->assertDontSee('data-dashboard-shell', false)
            ->assertSee('স্বাগতম, পরীক্ষা বক্তা');
    }

    public function test_all_dashboard_area_pages_use_old_layout(): void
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
                ->assertSee('data-site-header', false)
                ->assertDontSee('data-dashboard-shell', false);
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
                ->assertSee('data-site-header', false)
                ->assertDontSee('data-dashboard-shell', false);
        }
    }

    public function test_public_pages_keep_public_header(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('data-dashboard-shell', false)
            ->assertSee('data-site-header', false);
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

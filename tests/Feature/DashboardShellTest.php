<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Speaker;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Moin's 12 Dec 2026 dashboard brief: the authenticated area gets a
 * professional vertical sidebar (not the public top navigation),
 * role-based menus that map only to real routes, and an overview
 * built from real booking/profile data — never fabricated numbers.
 */
class DashboardShellTest extends AlochokTestCase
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

    public function test_verified_speaker_gets_sidebar_shell_with_real_menu(): void
    {
        $speaker = $this->publishedSpeaker();

        $response = $this->actingAs($speaker->user)->get(route('speaker.dashboard'));

        $response->assertOk()
            ->assertSee('data-dashboard-shell', false)
            ->assertSee('data-dashboard-sidebar', false)
            ->assertSee('স্বাগতম, পরীক্ষা বক্তা')
            ->assertSee('আপনার বক্তা অ্যাকাউন্টের কার্যক্রম এখানে পরিচালনা করুন')
            // Main menu — real routes and dashboard anchors only.
            ->assertSee('আমার প্রোফাইল')
            ->assertSee('ক্যালেন্ডার')
            ->assertSee(route('speaker.dashboard').'#calendar', false)
            ->assertSee('বুকিং অনুরোধ')
            ->assertSee(route('speaker.dashboard').'#requests', false)
            ->assertSee('তারিখ আমদানি')
            ->assertSee('চ্যাট')
            ->assertSee('বিজ্ঞপ্তি')
            // Financial — honest labels for the pages that exist.
            ->assertSee('প্রিমিয়াম ও পেমেন্ট')
            ->assertSee('মাসের রিপোর্ট')
            // Account.
            ->assertSee('সাহায্য ও সাপোর্ট')
            ->assertSee('ওয়েবসাইট দেখুন')
            ->assertSee('লগআউট')
            // No settings page exists — it must not be faked.
            ->assertDontSee('সেটিংস')
            // Section anchors the sidebar links to.
            ->assertSee('id="calendar"', false)
            ->assertSee('id="requests"', false)
            // Drawer + collapse controls for responsive behaviour.
            ->assertSee('data-dashboard-open', false)
            ->assertSee('data-dashboard-collapse', false);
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

    public function test_badges_match_pending_requests_unread_chat_and_notifications(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $this->booking($speaker, $organiser, 'requested', 10);
        $this->booking($speaker, $organiser, 'requested', 11);
        $this->booking($speaker, $organiser, 'requested', 12);

        $thread = ChatThread::create([
            'speaker_id' => $speaker->id,
            'organiser_id' => $organiser->id,
            'subject' => 'বুকিং',
            'last_message_at' => now(),
        ]);
        ChatMessage::create(['thread_id' => $thread->id, 'user_id' => $organiser->id, 'body' => 'আসসালামু আলাইকুম']);
        ChatMessage::create(['thread_id' => $thread->id, 'user_id' => $organiser->id, 'body' => 'তারিখটি কি ফাঁকা আছে?']);
        // Already-read and own messages must not count.
        ChatMessage::create(['thread_id' => $thread->id, 'user_id' => $organiser->id, 'body' => 'পুরোনো', 'read_at' => now()]);
        ChatMessage::create(['thread_id' => $thread->id, 'user_id' => $speaker->user_id, 'body' => 'নিজের বার্তা']);

        foreach (range(1, 4) as $i) {
            $speaker->user->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => 'App\\Notifications\\DecisionNotification',
                'data' => ['type' => 'booking_requested'],
            ]);
        }

        $html = $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/data-badge="requests"[^>]*>3<\/span>/', $html);
        $this->assertMatchesRegularExpression('/data-badge="chat"[^>]*>2<\/span>/', $html);
        $this->assertMatchesRegularExpression('/data-badge="notifications"[^>]*>4<\/span>/', $html);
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
            ->assertSee('স্বাগতম, '.$user->name)
            ->assertSee('data-profile-completion', false)
            ->assertSee('যাচাই অবস্থা')
            ->assertSee('আবেদন বাকি')
            ->assertSee('0%')
            // No booking statistics before a profile exists.
            ->assertDontSee('data-summary=', false)
            ->assertDontSee('মোট বুকিং');
    }

    public function test_organiser_menu_has_no_speaker_items(): void
    {
        $organiser = $this->organiser();

        $this->actingAs($organiser)->get(route('organiser.dashboard'))
            ->assertOk()
            ->assertSee('data-dashboard-shell', false)
            ->assertSee('আয়োজক অ্যাকাউন্ট')
            ->assertSee('ড্যাশবোর্ড')
            ->assertSee('চ্যাট')
            ->assertSee('বিজ্ঞপ্তি')
            ->assertSee('সাহায্য ও সাপোর্ট')
            ->assertSee('ওয়েবসাইট দেখুন')
            ->assertDontSee('আমার প্রোফাইল')
            ->assertDontSee('প্রিমিয়াম ও পেমেন্ট')
            ->assertDontSee('মাসের রিপোর্ট')
            ->assertDontSee('তারিখ আমদানি')
            ->assertDontSee('সেটিংস');
    }

    public function test_assistant_gets_speaker_menu_for_managed_profile(): void
    {
        $speaker = $this->publishedSpeaker();
        $assistant = User::factory()->create(['role' => 'assistant', 'name' => 'সহকারী ব্যক্তি']);
        $speaker->update(['assistant_user_id' => $assistant->id]);

        $this->actingAs($assistant)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('data-dashboard-shell', false)
            ->assertSee('সহকারী অ্যাকাউন্ট')
            ->assertSee('আমার প্রোফাইল')
            ->assertSee('ক্যালেন্ডার')
            ->assertSee('প্রিমিয়াম ও পেমেন্ট');
    }

    public function test_all_dashboard_area_pages_use_the_shell(): void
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
                ->assertSee('data-dashboard-shell', false);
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
                ->assertSee('data-dashboard-shell', false);
        }

        // Booking detail keeps the right menu per party.
        $this->actingAs($organiser)->get(route('bookings.show', $booking))
            ->assertDontSee('প্রিমিয়াম ও পেমেন্ট');
        $this->actingAs($speaker->user)->get(route('bookings.show', $booking))
            ->assertSee('প্রিমিয়াম ও পেমেন্ট');
    }

    public function test_public_pages_keep_public_header_without_dashboard_shell(): void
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

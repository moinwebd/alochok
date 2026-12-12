<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\ContactMessage;
use App\Models\Prospect;
use App\Models\VerificationApplication;

/**
 * Admin dashboard UI/UX redesign (12 Dec 2026): grouped sidebar,
 * welcome header, grouped statistics with real counts/links,
 * quick actions, recent activity + communication panels.
 * Speaker/organiser shells must stay untouched.
 */
class AdminDashboardRedesignTest extends AlochokTestCase
{
    public function test_admin_dashboard_shows_welcome_grouped_stats_and_real_counts(): void
    {
        $admin = $this->admin();
        $admin->update(['name' => 'Alochok Admin']);
        $speaker = $this->publishedSpeaker();
        VerificationApplication::create([
            'speaker_id' => $speaker->id,
            'user_id' => $speaker->user_id,
            'status' => 'pending',
        ]);
        $organiser = $this->organiser();
        Booking::create([
            'speaker_id' => $speaker->id,
            'organiser_id' => $organiser->id,
            'date' => now()->addDays(10)->toDateString(),
            'status' => 'requested',
            'district' => 'ঢাকা',
        ]);
        Prospect::create(['name' => 'প্রার্থী এক', 'status' => 'not_contacted']);
        ContactMessage::create([
            'name' => 'যোগাযোগকারী',
            'email' => 'visitor@example.com',
            'message' => 'আসসালামু আলাইকুম, তথ্য জানতে চাই।',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('স্বাগতম, Alochok Admin')
            ->assertSee('আপনার প্ল্যাটফর্মের সামগ্রিক কার্যক্রম এক নজরে দেখুন।')
            ->assertSee('data-area="admin"', false)
            // Primary + secondary groups, all 15 existing metrics.
            ->assertSee('অপেক্ষমাণ যাচাই')
            ->assertSee('প্রকাশিত বক্তা')
            ->assertSee('অপেক্ষমাণ বুকিং')
            ->assertSee('নিশ্চিত বুকিং')
            ->assertSee('অপেক্ষমাণ রিভিউ')
            ->assertSee('অপেক্ষমাণ রিপোর্ট')
            ->assertSee('পর্যালোচনা ও আর্থিক')
            ->assertSee('অপেক্ষমাণ প্রিমিয়াম')
            ->assertSee('অপেক্ষমাণ পেমেন্ট')
            ->assertSee('প্রশ্নোত্তর — প্রকাশের সিদ্ধান্ত বাকি')
            ->assertSee('প্রশ্ন — বক্তার উত্তর বাকি')
            ->assertSee('খসড়া লেখা')
            ->assertSee('প্রার্থী — যোগাযোগ হয়নি')
            ->assertSee('প্রার্থী ও যোগাযোগ')
            ->assertSee('প্রার্থী — যোগাযোগ/যাচাই চলছে')
            ->assertSee('প্রার্থী — যাচাই সম্পন্ন')
            ->assertSee('অপঠিত যোগাযোগ বার্তা')
            ->assertSee('মোট 1 জন প্রার্থী')
            // Stat cards link to the real filtered admin pages.
            ->assertSee(route('admin.bookings.index', ['status' => 'requested']), false)
            ->assertSee(route('admin.reviews.index', ['status' => 'pending']), false)
            ->assertSee(route('admin.prospects.index', ['status' => 'not_contacted']), false)
            ->assertSee(route('admin.contact.index', ['filter' => 'unread']), false)
            // Quick actions (existing routes only).
            ->assertSee('দ্রুত কাজ')
            ->assertSee('যাচাই আবেদন দেখুন')
            ->assertSee('নতুন ব্লগ লেখা')
            ->assertSee(route('admin.blog.create'), false)
            // Recent panels show the real records.
            ->assertSee('সাম্প্রতিক যাচাই আবেদন')
            ->assertSee('সাম্প্রতিক বুকিং')
            ->assertSee('সাম্প্রতিক যোগাযোগ বার্তা')
            ->assertSee('যোগাযোগকারী')
            ->assertSee('অপঠিত');
    }

    public function test_admin_sidebar_groups_and_no_fake_menu_items(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('প্রধান মেনু')
            ->assertSee('ব্যবস্থাপনা')
            ->assertSee('কনটেন্ট')
            ->assertSee('আর্থিক')
            ->assertSee('সিস্টেম')
            ->assertSee('প্রশ্নোত্তর')
            ->assertSee(route('admin.blog.index').'#proshnottor', false)
            ->assertSee('কার্যক্রম লগ')
            ->assertSee('লগআউট')
            // Pages that do not exist must not be invented.
            ->assertDontSee('ক্যাটাগরি')
            ->assertDontSee('পেজ ম্যানেজমেন্ট')
            ->assertDontSee('সেটিংস')
            ->assertDontSee('অ্যাডমিন প্রোফাইল')
            ->assertDontSee('বক্তা যোগ করুন');
    }

    public function test_admin_dashboard_empty_states_are_honest(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('এখনো কোনো নতুন আবেদন নেই।')
            ->assertSee('এখনো কোনো বুকিং নেই।')
            ->assertSee('এখনো কোনো কথোপকথন নেই।')
            ->assertSee('এখনো কোনো যোগাযোগ বার্তা নেই।');
    }

    public function test_recent_conversation_panel_links_to_thread(): void
    {
        $admin = $this->admin();
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $thread = ChatThread::create([
            'speaker_id' => $speaker->id,
            'organiser_id' => $organiser->id,
            'last_message_at' => now(),
        ]);
        ChatMessage::create([
            'thread_id' => $thread->id,
            'user_id' => $organiser->id,
            'body' => 'আসসালামু আলাইকুম',
        ]);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('সাম্প্রতিক কথোপকথন')
            ->assertSee(route('chat.show', $thread), false);
    }

    public function test_speaker_and_organiser_dashboards_unaffected(): void
    {
        $speaker = $this->publishedSpeaker();

        $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('data-area="speaker"', false)
            ->assertDontSee('আপনার প্ল্যাটফর্মের সামগ্রিক কার্যক্রম')
            ->assertDontSee('ব্যবস্থাপনা');

        $organiser = $this->organiser();
        $this->actingAs($organiser)->get(route('organiser.dashboard'))
            ->assertOk()
            ->assertSee('data-area="organiser"', false)
            ->assertDontSee('ব্যবস্থাপনা');
    }

    public function test_non_admin_cannot_open_admin_dashboard(): void
    {
        $organiser = $this->organiser();

        $this->actingAs($organiser)->get(route('admin.dashboard'))
            ->assertForbidden();
    }
}

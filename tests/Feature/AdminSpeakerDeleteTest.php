<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\ChatThread;
use App\Models\Speaker;
use Illuminate\Support\Facades\Route;

/**
 * Admin speaker delete (Moin, 13 Dec 2026): soft delete only.
 * Profile hidden everywhere public, history preserved, restore
 * brings it back exactly as it was. No hard delete exists.
 */
class AdminSpeakerDeleteTest extends AlochokTestCase
{
    public function test_admin_delete_hides_profile_everywhere_and_blocks_new_activity(): void
    {
        $admin = $this->admin();
        $speaker = $this->publishedSpeaker(['name' => 'মুছতে যাওয়া বক্তা']);
        $organiser = $this->organiser();

        $this->get(route('speakers.show', $speaker->slug))->assertOk();

        $this->actingAs($admin)
            ->post(route('admin.speakers.destroy', $speaker))
            ->assertRedirect(route('admin.speakers.index'));

        $this->assertSoftDeleted($speaker);
        // Public profile, directory, home and sitemap no longer
        // show the speaker.
        $this->get(route('speakers.show', $speaker->slug))->assertNotFound();
        $this->get(route('speakers.index'))->assertDontSee('মুছতে যাওয়া বক্তা');
        $this->get(route('home'))->assertDontSee('মুছতে যাওয়া বক্তা');
        $this->get(route('sitemap'))->assertDontSee($speaker->slug);

        // No new bookings, questions or reports can reach them.
        $this->actingAs($organiser)->post(route('bookings.store', $speaker->slug), [
            'date' => now()->addDays(10)->toDateString(),
        ])->assertNotFound();
        $this->actingAs($organiser)->post(route('questions.store', $speaker->slug), [
            'question' => 'প্রশ্ন?',
        ])->assertNotFound();
        $this->post(route('reports.store', $speaker->slug), [
            'reason' => 'পরীক্ষা',
        ])->assertNotFound();

        $this->assertDatabaseHas('activity_logs', ['action' => 'speaker.deleted']);
    }

    public function test_admin_can_see_deleted_tab_and_restore_previous_state(): void
    {
        $admin = $this->admin();
        $speaker = $this->publishedSpeaker(['name' => 'ফেরত আসা বক্তা']);
        $speaker->delete();

        // Normal list hides them; deleted tab shows them with a
        // restore action, and the detail page still opens.
        $this->actingAs($admin)->get(route('admin.speakers.index'))
            ->assertOk()->assertDontSee('ফেরত আসা বক্তা');
        $this->actingAs($admin)->get(route('admin.speakers.index', ['deleted' => 1]))
            ->assertOk()->assertSee('ফেরত আসা বক্তা')->assertSee('মুছে ফেলা')->assertSee('ফেরত আনুন');
        $this->actingAs($admin)->get(route('admin.speakers.show', $speaker))
            ->assertOk()->assertSee('এই প্রোফাইলটি মুছে ফেলা হয়েছে')->assertSee('প্রোফাইল ফেরত আনুন');

        $this->actingAs($admin)->post(route('admin.speakers.restore', $speaker))
            ->assertRedirect();

        $this->assertNotSoftDeleted($speaker->fresh());
        $this->assertSame('published', $speaker->fresh()->status);
        $this->assertTrue($speaker->fresh()->verified);
        $this->get(route('speakers.show', $speaker->slug))->assertOk()->assertSee('ফেরত আসা বক্তা');
        $this->assertDatabaseHas('activity_logs', ['action' => 'speaker.restored']);
    }

    public function test_organiser_history_stays_readable_after_delete(): void
    {
        $organiser = $this->organiser();
        $speaker = $this->publishedSpeaker(['name' => 'ইতিহাসের বক্তা']);
        $booking = $this->confirmedBooking($speaker, $organiser);
        $thread = ChatThread::where('booking_id', $booking->id)->first();

        $speaker->delete();

        // Booking detail, organiser dashboard and chat still show
        // the speaker's name — history is not erased.
        $this->actingAs($organiser)->get(route('bookings.show', $booking))
            ->assertOk()->assertSee('ইতিহাসের বক্তা');
        $this->actingAs($organiser)->get(route('organiser.dashboard'))
            ->assertOk()->assertSee('ইতিহাসের বক্তা');
        if ($thread) {
            $this->actingAs($organiser)->get(route('chat.show', $thread))
                ->assertOk()->assertSee('ইতিহাসের বক্তা');
        }
    }

    public function test_owner_dashboard_explains_deleted_profile_without_500(): void
    {
        $speaker = $this->publishedSpeaker(['name' => 'সরানো প্রোফাইল']);
        $owner = $speaker->user;
        $speaker->delete();

        $this->actingAs($owner)->get(route('speaker.dashboard'))
            ->assertOk()->assertSee('সরানো প্রোফাইল')->assertSee('অ্যাডমিন সরিয়ে দিয়েছেন');

        // Re-applying must not bypass the admin's deletion.
        $this->actingAs($owner)->get(route('applications.create'))
            ->assertRedirect(route('speaker.dashboard'));
    }

    public function test_non_admin_cannot_delete_or_restore(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();

        $this->actingAs($organiser)->post(route('admin.speakers.destroy', $speaker))
            ->assertForbidden();
        $this->assertNotSoftDeleted($speaker->fresh());

        $speaker->delete();
        $this->actingAs($organiser)->post(route('admin.speakers.restore', $speaker))
            ->assertForbidden();
        $this->assertSoftDeleted($speaker->fresh());

        // The speaker themself cannot delete either.
        $other = $this->publishedSpeaker();
        $this->actingAs($other->user)->post(route('admin.speakers.destroy', $other))
            ->assertForbidden();
        $this->assertNotSoftDeleted($other->fresh());
    }

    public function test_restore_blocked_when_owner_has_another_active_profile(): void
    {
        $admin = $this->admin();
        $speaker = $this->publishedSpeaker();
        $owner = $speaker->user;
        $speaker->delete();
        // Owner somehow got a second active profile meanwhile.
        Speaker::create([
            'user_id' => $owner->id, 'name' => 'দ্বিতীয় প্রোফাইল',
            'slug' => 'second-'.uniqid(), 'status' => 'draft', 'verified' => false,
        ]);

        $this->actingAs($admin)->post(route('admin.speakers.restore', $speaker))
            ->assertSessionHasErrors('restore');
        $this->assertSoftDeleted($speaker->fresh());
    }

    public function test_no_hard_delete_route_exists(): void
    {
        foreach (Route::getRoutes() as $route) {
            $this->assertNotSame('admin.speakers.force_destroy', $route->getName());
        }
        $this->assertFalse(method_exists(\App\Http\Controllers\Admin\SpeakerController::class, 'forceDestroy'));
    }

    public function test_cleaner_profile_page_structure_for_guest_and_owner(): void
    {
        $speaker = $this->publishedSpeaker([
            'name' => 'পরিষ্কার প্রোফাইল',
            'bio' => 'পরিচিতি লেখা।',
            'education' => [['degree' => 'দাওরায়ে হাদিস', 'institution' => 'নমুনা মাদ্রাসা', 'year' => '2015']],
        ]);

        // Guest: header CTA, calendar, booking card, collapsed
        // report, mobile CTA — everything still reachable.
        $this->get(route('speakers.show', $speaker->slug))
            ->assertOk()
            ->assertSee('পরিষ্কার প্রোফাইল')
            ->assertSee('পরিচিতি')
            ->assertSee('শিক্ষাগত যোগ্যতা')
            ->assertSee('শিডিউল ক্যালেন্ডার — আগামী ২৪ মাস')
            ->assertSee('বুকিং অনুরোধ')
            ->assertSee('লগইন করুন')
            ->assertSee('এই প্রোফাইল নিয়ে সমস্যা?')
            ->assertSee('রিপোর্ট করুন')
            ->assertSee('বুকিং অনুরোধ করুন');

        // Logged-in organiser gets the real booking form.
        $this->actingAs($this->organiser())->get(route('speakers.show', $speaker->slug))
            ->assertOk()->assertSee('বুকিং অনুরোধ পাঠান')->assertSee('অপেক্ষায় থাকুন');

        // Owner sees the dashboard shortcut, not a booking form.
        $this->actingAs($speaker->user)->get(route('speakers.show', $speaker->slug))
            ->assertOk()->assertSee('আমার ড্যাশবোর্ড')->assertDontSee('বুকিং অনুরোধ পাঠান');
    }
}

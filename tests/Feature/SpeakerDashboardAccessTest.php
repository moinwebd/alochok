<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Division;
use App\Models\Speaker;
use App\Models\User;
use App\Models\VerificationApplication;

/**
 * Regression tests for Moin's 12 Dec 2026 report: /bokta/dashboard
 * returned 404 for a freshly registered speaker. A speaker account
 * exists before its profile does — that onboarding state must show a
 * get-started dashboard, never a 404, and the whole speaker area must
 * fail gracefully until the profile exists.
 */
class SpeakerDashboardAccessTest extends AlochokTestCase
{
    public function test_new_speaker_without_profile_gets_get_started_dashboard(): void
    {
        $user = $this->speakerUser();

        $this->actingAs($user)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('যাচাইয়ের আবেদন দিয়ে আপনার বক্তা প্রোফাইল তৈরি হবে')
            ->assertSee('আবেদন ও নথি')
            ->assertSee(route('applications.create'), false);
    }

    public function test_registering_as_speaker_lands_on_a_working_dashboard(): void
    {
        $this->post(route('register.store'), [
            'name' => 'নতুন বক্তা',
            'email' => 'notun-bokta@test.local',
            'password' => 'Porikkha123',
            'password_confirmation' => 'Porikkha123',
            'role' => 'speaker',
        ])->assertRedirect(route('speaker.dashboard'));

        $this->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('স্বাগতম, নতুন বক্তা');
    }

    public function test_speaker_pages_redirect_to_dashboard_until_profile_exists(): void
    {
        $user = $this->speakerUser();

        foreach (['speaker.profile.edit', 'speaker.premium.index', 'speaker.premium.report', 'speaker.import'] as $route) {
            $this->actingAs($user)->get(route($route))
                ->assertRedirect(route('speaker.dashboard'))
                ->assertSessionHas('status');
        }

        // POST actions fail gracefully too — redirect + message, no 404/500.
        $this->actingAs($user)->post(route('speaker.profile.update'), ['designation' => 'খতিব'])
            ->assertRedirect(route('speaker.dashboard'))->assertSessionHas('status');
        $this->actingAs($user)->post(route('speaker.block'), ['date' => now()->addDays(3)->toDateString(), 'blocked' => 1])
            ->assertRedirect(route('speaker.dashboard'))->assertSessionHas('status');
        $this->actingAs($user)->post(route('speaker.import.store'), ['dates' => now()->addDays(3)->toDateString()])
            ->assertRedirect(route('speaker.dashboard'))->assertSessionHas('status');
        $this->actingAs($user)->post(route('speaker.premium.store'), [])
            ->assertRedirect(route('speaker.dashboard'))->assertSessionHas('status');
    }

    public function test_organiser_and_admin_are_sent_to_their_own_dashboard(): void
    {
        foreach (['speaker.dashboard', 'speaker.profile.edit', 'speaker.premium.index', 'speaker.premium.report', 'speaker.import'] as $route) {
            $this->actingAs($this->organiser())->get(route($route))
                ->assertRedirect(route('organiser.dashboard'))->assertSessionHas('status');
            $this->actingAs($this->admin())->get(route($route))
                ->assertRedirect(route('admin.dashboard'))->assertSessionHas('status');
        }
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get(route('speaker.dashboard'))->assertRedirect(route('login'));
    }

    public function test_verified_speaker_and_assistant_still_get_the_real_dashboard(): void
    {
        $speaker = $this->publishedSpeaker();
        $assistant = User::factory()->create(['role' => 'assistant']);
        $speaker->update(['assistant_user_id' => $assistant->id]);

        $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()->assertSee('বুকিং ক্যালেন্ডার');
        $this->actingAs($assistant)->get(route('speaker.calendar'))
            ->assertOk()->assertSee('আমার ক্যালেন্ডার');
        $this->actingAs($assistant)->get(route('speaker.profile.edit'))->assertOk();
    }

    public function test_unassigned_assistant_gets_guidance_not_404(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);

        $this->actingAs($assistant)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('এখনো কোনো বক্তার প্রোফাইলের দায়িত্ব দেওয়া হয়নি');
        $this->actingAs($assistant)->get(route('speaker.profile.edit'))
            ->assertRedirect(route('speaker.dashboard'));
    }

    public function test_pending_application_shows_status_and_steps(): void
    {
        $user = $this->speakerUser();
        $speaker = Speaker::create([
            'user_id' => $user->id, 'name' => 'অপেক্ষমাণ বক্তা',
            'slug' => 'pending-'.uniqid(), 'status' => 'draft',
        ]);
        VerificationApplication::create([
            'speaker_id' => $speaker->id, 'user_id' => $user->id,
            'status' => 'pending', 'step_identity' => true,
        ]);

        $this->actingAs($user)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('আবেদন যাচাই চলছে')
            ->assertSee('সম্পন্ন')
            ->assertSee('অপেক্ষমাণ');
    }

    public function test_rejected_application_shows_reason_and_reapply_path(): void
    {
        $user = $this->speakerUser();
        $speaker = Speaker::create([
            'user_id' => $user->id, 'name' => 'বাতিল বক্তা',
            'slug' => 'rejected-'.uniqid(), 'status' => 'draft',
        ]);
        VerificationApplication::create([
            'speaker_id' => $speaker->id, 'user_id' => $user->id,
            'status' => 'rejected', 'rejection_reason' => 'সার্টিফিকেটের ছবি ঝাপসা।',
        ]);

        $this->actingAs($user)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('আবেদন বাতিল হয়েছে')
            ->assertSee('সার্টিফিকেটের ছবি ঝাপসা।')
            ->assertSee('আবার আবেদন করুন');
    }

    public function test_application_saves_district_and_category(): void
    {
        $division = Division::create(['name' => 'ঢাকা', 'slug' => 'dhaka']);
        $district = District::create([
            'division_id' => $division->id, 'name' => 'গাজীপুর',
            'slug' => 'gazipur',
        ]);
        $user = $this->speakerUser();

        $this->actingAs($user)->post(route('applications.store'), [
            'name' => 'ক্যারিয়ার উপদেষ্টা',
            'category' => 'career',
            'district_id' => $district->id,
            'topics' => ['planning', 'jobs'],
            'nid_document' => $this->nidFile(), 'consent' => '1',
        ])->assertRedirect(route('speaker.dashboard'));

        $speaker = $user->fresh()->speaker;
        $this->assertNotNull($speaker);
        $this->assertSame('career', $speaker->category);
        $this->assertSame($district->id, $speaker->district_id);
        $this->assertSame($division->id, $speaker->division_id);
        $this->assertSame(['planning', 'jobs'], $speaker->topics);
    }

    public function test_pending_application_cannot_be_submitted_twice(): void
    {
        $user = $this->speakerUser();

        $this->actingAs($user)->post(route('applications.store'), ['name' => 'প্রথম আবেদন', 'nid_document' => $this->nidFile(), 'consent' => '1']);
        $this->actingAs($user)->post(route('applications.store'), ['name' => 'দ্বিতীয় আবেদন'])
            ->assertRedirect(route('speaker.dashboard'))->assertSessionHas('status');

        $this->assertSame(1, Speaker::where('user_id', $user->id)->count());
        $this->assertSame(1, VerificationApplication::where('user_id', $user->id)->count());
    }

    public function test_reapplying_after_rejection_reuses_the_same_profile(): void
    {
        $user = $this->speakerUser();
        $this->actingAs($user)->post(route('applications.store'), ['name' => 'আবার আবেদনকারী', 'nid_document' => $this->nidFile(), 'consent' => '1']);
        $speaker = $user->fresh()->speaker;
        $slug = $speaker->slug;
        VerificationApplication::where('user_id', $user->id)
            ->update(['status' => 'rejected', 'rejection_reason' => 'নথি অসম্পূর্ণ।']);

        $this->actingAs($user)->post(route('applications.store'), [
            'name' => 'আবার আবেদনকারী', 'designation' => 'শিক্ষক',
            'nid_document' => $this->nidFile(), 'consent' => '1',
        ])->assertRedirect(route('speaker.dashboard'));

        $this->assertSame(1, Speaker::where('user_id', $user->id)->count());
        $this->assertSame($slug, $speaker->fresh()->slug);
        $this->assertSame('শিক্ষক', $speaker->fresh()->designation);
        $this->assertSame(2, VerificationApplication::where('user_id', $user->id)->count());
        $this->assertSame('pending', VerificationApplication::where('user_id', $user->id)->latest('id')->first()->status);
    }

    public function test_verified_speaker_cannot_apply_again(): void
    {
        $speaker = $this->publishedSpeaker();

        $this->actingAs($speaker->user)->get(route('applications.create'))
            ->assertRedirect(route('speaker.dashboard'));
        $this->actingAs($speaker->user)->post(route('applications.store'), ['name' => 'আরেকটি প্রোফাইল'])
            ->assertRedirect(route('speaker.dashboard'));

        $this->assertSame(1, Speaker::where('user_id', $speaker->user_id)->count());
    }

    public function test_speaker_and_admin_are_sent_away_from_organiser_dashboard(): void
    {
        $this->actingAs($this->speakerUser())->get(route('organiser.dashboard'))
            ->assertRedirect(route('speaker.dashboard'));
        $this->actingAs($this->admin())->get(route('organiser.dashboard'))
            ->assertRedirect(route('admin.dashboard'));
        $this->actingAs($this->organiser())->get(route('organiser.dashboard'))->assertOk();
    }
}

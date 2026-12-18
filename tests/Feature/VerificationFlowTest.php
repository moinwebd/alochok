<?php

namespace Tests\Feature;

use App\Models\Speaker;
use App\Models\VerificationApplication;
use App\Models\VerificationHistory;

class VerificationFlowTest extends AlochokTestCase
{
    public function test_speaker_can_apply_and_admin_approves_only_when_all_steps_done(): void
    {
        $speakerUser = $this->speakerUser();
        $admin = $this->admin();

        // Speaker applies.
        $response = $this->actingAs($speakerUser)->post('/abedon', [
            'name' => 'পরীক্ষা বক্তা',
            'designation' => 'খতিব',
            'topics' => ['tafsir'],
            'nid_document' => $this->nidFile(),
            'consent' => '1',
        ]);
        $response->assertRedirect(route('speaker.dashboard'));
        $speaker = Speaker::where('name', 'পরীক্ষা বক্তা')->first();
        $this->assertNotNull($speaker);
        $this->assertSame('draft', $speaker->status);
        $this->assertFalse($speaker->verified);

        $application = VerificationApplication::where('speaker_id', $speaker->id)->first();
        $this->assertNotNull($application);
        $this->assertSame('pending', $application->status);

        // Approve too early: not all 4 steps done.
        $response = $this->actingAs($admin)
            ->post(route('admin.verification.approve', $application));
        $response->assertSessionHasErrors();
        $this->assertSame('pending', $application->fresh()->status);

        // Admin completes the 4 steps, then approves.
        $this->actingAs($admin)->post(route('admin.verification.steps', $application), [
            'step_identity' => '1',
            'step_video_call' => '1',
            'step_institution' => '1',
            'step_social' => '1',
            'video_call_notes' => 'Video call done, identity matched.',
            'institution_notes' => 'Institution confirmed.',
        ]);
        $response = $this->actingAs($admin)
            ->post(route('admin.verification.approve', $application));
        $response->assertRedirect(route('admin.verification.index'));

        $speaker = $speaker->fresh();
        $this->assertTrue($speaker->verified);
        $this->assertSame('published', $speaker->status);
        $this->assertNotNull($speaker->verified_at);
        $this->assertNotNull($speaker->reverify_due_at);
        $this->assertSame('approved', $application->fresh()->status);
        $this->assertTrue(VerificationHistory::where('speaker_id', $speaker->id)
            ->where('action', 'approved')->exists());
    }

    public function test_application_without_nid_is_rejected_with_bengali_error(): void
    {
        $speakerUser = $this->speakerUser();

        $response = $this->actingAs($speakerUser)->post('/abedon', [
            'name' => 'এনআইডি ছাড়া বক্তা',
            'topics' => ['tafsir'],
        ]);

        $response->assertSessionHasErrors('nid_document');
        $this->assertStringContainsString(
            'বাধ্যতামূলক',
            session('errors')->first('nid_document')
        );
        $this->assertSame(0, VerificationApplication::count());
        $this->assertNull($speakerUser->fresh()->speaker);
    }

    public function test_admin_cannot_approve_application_without_nid(): void
    {
        $admin = $this->admin();
        $speaker = $this->publishedSpeaker(['verified' => false, 'status' => 'draft']);
        // Legacy / admin-created application: no NID on file.
        $application = VerificationApplication::create([
            'speaker_id' => $speaker->id, 'user_id' => $this->speakerUser()->id,
            'step_identity' => true, 'step_video_call' => true,
            'step_institution' => true, 'step_social' => true,
        ]);

        $response = $this->actingAs($admin)
            ->post(route('admin.verification.approve', $application));

        $response->assertSessionHasErrors('application');
        $this->assertSame('pending', $application->fresh()->status);
        $this->assertFalse($speaker->fresh()->verified);
    }

    public function test_reject_requires_a_written_reason(): void
    {
        $admin = $this->admin();
        $speaker = $this->publishedSpeaker(['verified' => false, 'status' => 'draft']);
        $application = VerificationApplication::create([
            'speaker_id' => $speaker->id, 'user_id' => $this->speakerUser()->id,
        ]);

        $response = $this->actingAs($admin)
            ->post(route('admin.verification.reject', $application), ['reason' => '']);
        $response->assertSessionHasErrors('reason');

        $response = $this->actingAs($admin)
            ->post(route('admin.verification.reject', $application), ['reason' => 'সার্টিফিকেট মেলেনি।']);
        $response->assertRedirect(route('admin.verification.index'));
        $this->assertSame('rejected', $application->fresh()->status);
        $this->assertSame('সার্টিফিকেট মেলেনি।', $application->fresh()->rejection_reason);
    }

    public function test_duplicate_name_sets_warning_flag(): void
    {
        $this->publishedSpeaker(['name' => 'পরীক্ষা বক্তা', 'slug' => 'dup-1']);
        $speakerUser = $this->speakerUser();

        $this->actingAs($speakerUser)->post('/abedon', [
            'name' => 'পরীক্ষা বক্তা',
            'nid_document' => $this->nidFile(),
            'consent' => '1',
            ]);

        $application = VerificationApplication::latest()->first();
        $this->assertTrue($application->duplicate_warning);
    }

    public function test_admin_panel_requires_admin_role(): void
    {
        $response = $this->actingAs($this->organiser())->get(route('admin.dashboard'));
        $response->assertForbidden();
    }
}

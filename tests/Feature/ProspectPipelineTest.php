<?php

namespace Tests\Feature;

use App\Models\Prospect;
use Database\Seeders\DivisionDistrictSeeder;
use Database\Seeders\ProspectSeeder;

class ProspectPipelineTest extends AlochokTestCase
{
    private function seedProspects(): void
    {
        $this->seed([DivisionDistrictSeeder::class, ProspectSeeder::class]);
    }

    public function test_seeder_imports_exactly_the_20_approved_candidates(): void
    {
        $this->seedProspects();

        $this->assertSame(20, Prospect::count());
        $this->assertSame(20, Prospect::where('status', 'not_contacted')->count());
        $this->assertSame(0, Prospect::where('status', 'verified')->count());
        $this->assertSame(0, Prospect::whereNotNull('speaker_id')->count());
        $this->assertSame(12, Prospect::where('contact_route_status', 'found')->count());
        $this->assertSame(4, Prospect::where('contact_route_status', 'partial')->count());
        // The 4 routes that stay not found — search was stopped, not completed.
        $this->assertSame(4, Prospect::where('contact_route_status', 'not_found')->count());
        // Every checklist starts all-pending.
        foreach (Prospect::all() as $prospect) {
            $this->assertSame(0, $prospect->checklistDoneCount());
        }
    }

    public function test_prospect_pages_are_admin_only(): void
    {
        $this->seedProspects();
        $prospect = Prospect::first();

        $this->get(route('admin.prospects.index'))->assertRedirect(route('admin.login'));
        $this->actingAs($this->organiser())
            ->get(route('admin.prospects.index'))->assertForbidden();
        $this->actingAs($this->admin())
            ->get(route('admin.prospects.index'))->assertOk()
            ->assertSee($prospect->name);
        $this->actingAs($this->admin())
            ->get(route('admin.prospects.show', $prospect))->assertOk()
            ->assertSee('যাচাইকৃত বক্তা নন');
    }

    public function test_admin_can_change_status_and_rejection_needs_a_reason(): void
    {
        $this->seedProspects();
        $prospect = Prospect::first();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.prospects.status', $prospect), [
            'status' => 'contacted',
        ])->assertRedirect();
        $this->assertSame('contacted', $prospect->fresh()->status);

        // Rejected without a reason is refused.
        $this->actingAs($admin)->post(route('admin.prospects.status', $prospect), [
            'status' => 'rejected',
        ])->assertSessionHasErrors('rejection_reason');
        $this->assertSame('contacted', $prospect->fresh()->status);

        $this->actingAs($admin)->post(route('admin.prospects.status', $prospect), [
            'status' => 'rejected', 'rejection_reason' => 'সাড়া নেই',
        ])->assertRedirect();
        $this->assertSame('rejected', $prospect->fresh()->status);

        // 'verified' cannot be set directly — no linked verified speaker.
        $this->actingAs($admin)->post(route('admin.prospects.status', $prospect), [
            'status' => 'verified',
        ])->assertSessionHasErrors('status');
    }

    public function test_checklist_toggle_and_contact_log(): void
    {
        $this->seedProspects();
        $prospect = Prospect::first();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.prospects.checklist', $prospect), [
            'step' => 'identity', 'value' => 'done',
        ])->assertRedirect();
        $this->assertSame(1, $prospect->fresh()->checklistDoneCount());

        $this->actingAs($admin)->post(route('admin.prospects.contact', $prospect), [
            'contacted_at' => today()->toDateString(),
            'channel' => 'facebook', 'outcome' => 'no_reply', 'note' => 'বার্তা পাঠানো হয়েছে',
        ])->assertRedirect();
        $this->assertSame(1, $prospect->fresh()->contactLogs()->count());
        // First contact moves not_contacted -> contacted.
        $this->assertSame('contacted', $prospect->fresh()->status);
    }

    public function test_convert_creates_draft_unverified_speaker_only_from_in_progress(): void
    {
        $this->seedProspects();
        $prospect = Prospect::first();
        $admin = $this->admin();

        // Too early: not yet in verification.
        $this->actingAs($admin)->post(route('admin.prospects.convert', $prospect))
            ->assertSessionHasErrors('convert');
        $this->assertSame(0, \App\Models\Speaker::where('slug', $prospect->slug)->count());

        $prospect->update(['status' => 'verification_in_progress']);
        $this->actingAs($admin)->post(route('admin.prospects.convert', $prospect))
            ->assertRedirect(route('admin.speakers.show', \App\Models\Speaker::where('slug', $prospect->slug)->first()));

        $speaker = \App\Models\Speaker::where('slug', $prospect->slug)->first();
        $this->assertNotNull($speaker);
        $this->assertSame('draft', $speaker->status);
        $this->assertFalse((bool) $speaker->verified);
        $this->assertSame('islamic', $speaker->category);
        // Prospect stays in verification — only the speaker's own
        // 4-step verification can mark it verified.
        $this->assertSame('verification_in_progress', $prospect->fresh()->status);
        $this->assertSame($speaker->id, $prospect->fresh()->speaker_id);

        // Second conversion is refused.
        $this->actingAs($admin)->post(route('admin.prospects.convert', $prospect))
            ->assertSessionHasErrors('convert');
    }

    public function test_prospects_never_appear_on_any_public_page(): void
    {
        $this->seedProspects();
        $name = Prospect::first()->name;

        $this->get(route('speakers.index'))->assertOk()->assertDontSee($name);
        $this->get(route('sitemap'))->assertOk()->assertDontSee($name);
        $this->get('/')->assertOk()->assertDontSee($name);
        // No public route exists for a prospect (404, not a leak).
        $this->get('/bokta/'.$name)->assertNotFound();
    }
}

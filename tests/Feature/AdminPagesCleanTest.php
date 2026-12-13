<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Prospect;
use App\Models\VerificationApplication;

/**
 * Admin inner pages clean/easy pass (12 Dec 2026): every admin page
 * renders with the shared page-header pattern, functions unchanged,
 * non-admins stay out, speaker/organiser dashboards unaffected.
 */
class AdminPagesCleanTest extends AlochokTestCase
{
    public function test_every_admin_page_renders_with_shared_header_pattern(): void
    {
        $admin = $this->admin();
        $speaker = $this->publishedSpeaker();
        $application = VerificationApplication::create([
            'speaker_id' => $speaker->id,
            'user_id' => $speaker->user_id,
            'status' => 'pending',
        ]);
        $prospect = Prospect::create(['name' => 'প্রার্থী এক', 'status' => 'not_contacted']);
        $post = BlogPost::create([
            'author_id' => $admin->id,
            'title' => 'পরীক্ষা লেখা',
            'slug' => 'porikkha-lekha',
            'body' => 'দেহ',
            'status' => 'draft',
        ]);
        $this->premiumPlan();

        $pages = [
            'admin.verification.index' => [],
            'admin.verification.show' => [$application],
            'admin.speakers.index' => [],
            'admin.speakers.show' => [$speaker],
            'admin.prospects.index' => [],
            'admin.prospects.show' => [$prospect],
            'admin.bookings.index' => [],
            'admin.reviews.index' => [],
            'admin.reports.index' => [],
            'admin.contact.index' => [],
            'admin.activity.index' => [],
            'admin.blog.index' => [],
            'admin.blog.create' => [],
            'admin.blog.edit' => [$post],
            'admin.premium.requests' => [],
            'admin.premium.plans' => [],
            'admin.payments.index' => [],
        ];

        foreach ($pages as $route => $params) {
            $this->actingAs($admin)->get(route($route, $params))
                ->assertOk()
                ->assertSee('অ্যাডমিন প্যানেল', false);
        }

        // Detail pages carry a back link to their list.
        $this->actingAs($admin)->get(route('admin.verification.show', $application))
            ->assertSee('যাচাইকেন্দ্রে ফিরুন', false);
        $this->actingAs($admin)->get(route('admin.blog.edit', $post))
            ->assertSee('ব্লগে ফিরুন', false);
    }

    public function test_non_admin_cannot_open_admin_inner_pages(): void
    {
        $organiser = $this->organiser();

        foreach (['admin.verification.index', 'admin.speakers.index', 'admin.bookings.index', 'admin.blog.index', 'admin.payments.index'] as $route) {
            $this->actingAs($organiser)->get(route($route))->assertForbidden();
        }
    }

    public function test_speaker_and_organiser_dashboards_unaffected(): void
    {
        $speaker = $this->publishedSpeaker();
        $this->actingAs($speaker->user)->get(route('speaker.dashboard'))->assertOk();
        $this->actingAs($this->organiser())->get(route('organiser.dashboard'))->assertOk();
    }
}

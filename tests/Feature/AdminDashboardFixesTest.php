<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\BlogPost;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\ContactMessage;
use App\Models\PremiumPlan;
use App\Models\PremiumRequest;
use App\Models\Prospect;
use App\Models\Question;
use App\Models\Report;
use App\Models\Speaker;
use App\Models\User;
use App\Models\VerificationApplication;
use App\Services\CalendarService;

/**
 * Regression tests for the 12 Dec admin-dashboard fix batch:
 * re-verification flow, same-day confirm + book-on-behalf cleanup,
 * Q&A guards, array-status 500, to-blog slug collision, cross-table
 * TrxID, report notes, premium plan create/delete, contact delete.
 */
class AdminDashboardFixesTest extends AlochokTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'payments.bkash_number' => '01700000001',
            'payments.nagad_number' => '01700000002',
        ]);
    }

    private function dueSpeaker(array $overrides = []): Speaker
    {
        return $this->publishedSpeaker(array_merge([
            'reverify_due_at' => now()->subDay(),
        ], $overrides));
    }

    private function completeSteps(VerificationApplication $application): void
    {
        $application->update([
            'step_identity' => true, 'step_video_call' => true,
            'step_institution' => true, 'step_social' => true,
            'video_call_notes' => 'ভিডিও কলে মিলেছে।',
            'institution_notes' => 'প্রতিষ্ঠান নিশ্চিত করেছে।',
        ]);
    }

    public function test_admin_starts_reverification_and_reapproval_extends_due_date_without_downtime(): void
    {
        $admin = $this->admin();
        $speaker = $this->dueSpeaker();

        // Dashboard flags the due speaker with the true total.
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()->assertSee('পুনঃযাচাই বাকি (মোট 1 জন)', false)
            ->assertSee('পুনঃযাচাই শুরু করুন');

        $this->actingAs($admin)->post(route('admin.speakers.reverify', $speaker))
            ->assertRedirect();
        $application = VerificationApplication::first();
        $this->assertNotNull($application);
        $this->assertTrue($application->is_reverification);
        $this->assertSame('pending', $application->status);
        $this->assertSame($speaker->user_id, $application->user_id);

        // No downtime: still verified + published while pending,
        // and a second start is blocked by the duplicate guard.
        $this->assertTrue($speaker->fresh()->verified);
        $this->assertSame('published', $speaker->fresh()->status);
        $this->actingAs($admin)->post(route('admin.speakers.reverify', $speaker))
            ->assertSessionHasErrors('reverify');
        $this->assertSame(1, VerificationApplication::count());

        $this->completeSteps($application);
        $this->actingAs($admin)->post(route('admin.verification.approve', $application))
            ->assertRedirect()->assertSessionHas('status');

        $speaker->refresh();
        $this->assertTrue($speaker->verified);
        $this->assertSame('published', $speaker->status);
        $this->assertTrue($speaker->reverify_due_at->greaterThan(now()->addMonths(11)));
        $this->assertDatabaseHas('verification_histories', [
            'speaker_id' => $speaker->id, 'action' => 'approved',
        ]);
        $this->assertDatabaseHas('verification_histories', [
            'speaker_id' => $speaker->id, 'action' => 'reverification_started',
        ]);

        // Audit trail on the decided application page.
        $this->actingAs($admin)->get(route('admin.verification.show', $application))
            ->assertOk()->assertSee('সিদ্ধান্তের রেকর্ড')
            ->assertSee($admin->name)
            ->assertSee('ভিডিও কলে মিলেছে।')
            ->assertSee('প্রতিষ্ঠান নিশ্চিত করেছে।');
    }

    public function test_rejected_reverification_keeps_profile_published_and_flagged(): void
    {
        $admin = $this->admin();
        $speaker = $this->dueSpeaker();

        $this->actingAs($admin)->post(route('admin.speakers.reverify', $speaker));
        $application = VerificationApplication::first();
        $this->actingAs($admin)->post(route('admin.verification.reject', $application), [
            'reason' => 'ভিডিও কলে যোগাযোগ হয়নি।',
        ])->assertRedirect();

        // Conservative choice: stays verified/published, due date
        // stays past so the dashboard keeps flagging it.
        $speaker->refresh();
        $this->assertTrue($speaker->verified);
        $this->assertSame('published', $speaker->status);
        $this->assertTrue($speaker->reverify_due_at->isPast());

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()->assertSee('পুনঃযাচাই বাতিল হয়েছে')
            ->assertSee('ভিডিও কলে যোগাযোগ হয়নি।');

        // And it can be started again.
        $this->actingAs($admin)->post(route('admin.speakers.reverify', $speaker))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(2, VerificationApplication::count());
    }

    public function test_reverify_due_list_excludes_drafts_and_unverified_cannot_start(): void
    {
        $admin = $this->admin();
        $draft = $this->dueSpeaker(['status' => 'draft', 'name' => 'খসড়া বক্তা']);
        $live = $this->dueSpeaker(['name' => 'লাইভ বক্তা']);

        $this->actingAs($admin)->get(route('admin.speakers.index', ['reverify' => 'due']))
            ->assertOk()->assertSee('লাইভ বক্তা')->assertDontSee('খসড়া বক্তা');

        $unverified = Speaker::create([
            'name' => 'অযাচাইকৃত', 'slug' => 'unverified-'.uniqid(),
            'fee_type' => 'negotiable', 'verified' => false, 'status' => 'draft',
        ]);
        $this->actingAs($admin)->post(route('admin.speakers.reverify', $unverified))
            ->assertSessionHasErrors('reverify');
        $this->assertSame(0, VerificationApplication::count());
    }

    public function test_same_day_booking_can_be_confirmed_but_past_cannot(): void
    {
        $speaker = $this->publishedSpeaker();
        $calendar = app(CalendarService::class);

        $today = $calendar->requestBooking($speaker, $this->organiser(), [
            'date' => today()->toDateString(),
        ]);
        $confirmed = $calendar->confirmBooking($today, $this->admin());
        $this->assertSame('confirmed', $confirmed->status);

        $past = Booking::create([
            'speaker_id' => $speaker->id,
            'organiser_id' => $this->organiser()->id,
            'date' => today()->subDay()->toDateString(),
            'status' => 'requested',
            'hold_expires_at' => now()->addHours(72),
        ]);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $calendar->confirmBooking($past, $this->admin());
    }

    public function test_admin_book_on_behalf_today_works_and_conflict_leaves_no_orphans(): void
    {
        $admin = $this->admin();
        $speaker = $this->publishedSpeaker();

        // Today, with event type + details, new organiser account.
        $this->actingAs($admin)->post(route('admin.speakers.book', $speaker), [
            'organiser_email' => 'new-organiser@example.com',
            'date' => today()->toDateString(),
            'district' => 'ঢাকা',
            'event_type' => 'ওয়াজ মাহফিল',
            'details' => 'সন্ধ্যায়।',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $booking = Booking::first();
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame('ওয়াজ মাহফিল', $booking->event_type);
        $this->assertSame('সন্ধ্যায়।', $booking->details);
        $this->assertDatabaseHas('users', ['email' => 'new-organiser@example.com']);

        // Same day again with a brand-new email: conflict, and NO
        // orphan organiser account or requested booking is left.
        $this->actingAs($admin)->post(route('admin.speakers.book', $speaker), [
            'organiser_email' => 'orphan@example.com',
            'date' => today()->toDateString(),
        ])->assertSessionHasErrors('date');
        $this->assertDatabaseMissing('users', ['email' => 'orphan@example.com']);
        $this->assertSame(1, Booking::count());
    }

    public function test_question_reject_needs_reason_and_cannot_reject_published(): void
    {
        $admin = $this->admin();
        $speaker = $this->publishedSpeaker();
        $published = Question::create([
            'speaker_id' => $speaker->id, 'asker_id' => $this->organiser()->id,
            'question' => 'প্রকাশিত প্রশ্ন?', 'answer' => 'উত্তর।',
            'status' => 'published', 'speaker_consent' => true, 'published_at' => now(),
        ]);
        $pending = Question::create([
            'speaker_id' => $speaker->id, 'asker_id' => $this->organiser()->id,
            'question' => 'অপেক্ষমাণ প্রশ্ন?',
        ]);

        $this->actingAs($admin)->post(route('admin.questions.reject', $published), [
            'rejection_reason' => 'কারণ।',
        ])->assertSessionHasErrors('question');
        $this->assertSame('published', $published->fresh()->status);

        $this->actingAs($admin)->post(route('admin.questions.reject', $pending), [])
            ->assertSessionHasErrors('rejection_reason');
        $this->assertSame('pending', $pending->fresh()->status);

        $this->actingAs($admin)->post(route('admin.questions.reject', $pending), [
            'rejection_reason' => 'অপ্রাসঙ্গিক।',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('rejected', $pending->fresh()->status);
        $this->assertSame('অপ্রাসঙ্গিক।', $pending->fresh()->rejection_reason);

        // A rejected question cannot be resurrected by answering.
        $this->actingAs($speaker->user)->post(route('questions.answer', $pending), [
            'answer' => 'দেরি করা উত্তর।', 'speaker_consent' => 1,
        ])->assertSessionHasErrors('answer');
        $this->assertSame('rejected', $pending->fresh()->status);
        $this->assertNull($pending->fresh()->answer);
    }

    public function test_editing_published_answer_goes_back_to_remoderation(): void
    {
        $speaker = $this->publishedSpeaker();
        $publishedAt = now()->subDay();
        $question = Question::create([
            'speaker_id' => $speaker->id, 'asker_id' => $this->organiser()->id,
            'question' => 'প্রশ্ন?', 'answer' => 'পুরোনো উত্তর।',
            'status' => 'published', 'speaker_consent' => true,
            'published_at' => $publishedAt,
        ]);

        // M7: a materially edited published answer returns to
        // pending moderation, unpublished until admin re-approves.
        $this->actingAs($speaker->user)->post(route('questions.answer', $question), [
            'answer' => 'নতুন উত্তর।', 'speaker_consent' => 1,
        ])->assertRedirect();
        $question->refresh();
        $this->assertSame('answered', $question->status);
        $this->assertSame('নতুন উত্তর।', $question->answer);
        $this->assertNull($question->published_at);

        // Admin re-approves, then withdrawing consent in an edit
        // (same text) unpublishes explicitly.
        $this->actingAs($this->admin())->post(route('admin.questions.publish', $question));
        $this->assertSame('published', $question->fresh()->status);
        $this->actingAs($speaker->user)->post(route('questions.answer', $question), [
            'answer' => 'নতুন উত্তর।', 'speaker_consent' => 0,
        ]);
        $question->refresh();
        $this->assertSame('answered', $question->status);
        $this->assertNull($question->published_at);
    }

    public function test_prospects_array_status_does_not_500(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.prospects.index').'?status[]=x')
            ->assertOk();
    }

    public function test_to_blog_slug_collision_uniquifies_instead_of_500(): void
    {
        $admin = $this->admin();
        $speaker = $this->publishedSpeaker();
        $question = Question::create([
            'speaker_id' => $speaker->id, 'asker_id' => $this->organiser()->id,
            'question' => 'স্লাগ প্রশ্ন?', 'answer' => 'স্লাগ উত্তর।',
            'answered_by' => $speaker->user_id,
            'status' => 'published', 'speaker_consent' => true, 'published_at' => now(),
        ]);
        // A hand-written post already owns prosno-{id}.
        BlogPost::create([
            'author_id' => $admin->id, 'title' => 'হাতে লেখা',
            'slug' => 'prosno-'.$question->id, 'body' => 'লেখা।',
            'status' => 'published', 'published_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('admin.questions.to_blog', $question))
            ->assertRedirect()->assertSessionHasNoErrors();
        $post = BlogPost::where('question_id', $question->id)->first();
        $this->assertNotNull($post);
        $this->assertSame('prosno-'.$question->id.'-2', $post->slug);

        // Draft existing post gets an honest message.
        $post->update(['status' => 'draft', 'published_at' => null]);
        $this->actingAs($admin)->post(route('admin.questions.to_blog', $question))
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'খসড়া'));
    }

    public function test_trxid_cannot_be_reused_across_booking_payments_and_premium(): void
    {
        $speaker = $this->makePremiumEligible($this->publishedSpeaker());
        $organiser = $this->organiser();
        $booking = $this->confirmedBooking($speaker, $organiser);
        $plan = $this->premiumPlan();

        // Booking payment first…
        $this->actingAs($organiser)->post(route('bookings.payment.store', $booking), [
            'amount_bdt' => 5000, 'payment_method' => 'bkash', 'trx_id' => 'CROSS1',
        ])->assertSessionHasNoErrors();

        // …the same method+TrxID cannot become a premium request.
        $this->actingAs($speaker->user)->post(route('speaker.premium.store'), [
            'premium_plan_id' => $plan->id, 'payment_method' => 'bkash', 'trx_id' => 'CROSS1',
        ])->assertSessionHasErrors('trx_id');
        $this->assertSame(0, PremiumRequest::count());

        // Premium first, then booking payment with the same TrxID.
        $this->actingAs($speaker->user)->post(route('speaker.premium.store'), [
            'premium_plan_id' => $plan->id, 'payment_method' => 'nagad', 'trx_id' => 'CROSS2',
        ])->assertSessionHasNoErrors();
        $this->actingAs($organiser)->post(route('bookings.payment.store', $booking), [
            'amount_bdt' => 5000, 'payment_method' => 'nagad', 'trx_id' => 'CROSS2',
        ])->assertSessionHasErrors('trx_id');
        $this->assertSame(1, BookingPayment::count());

        // H2: the DB unique index itself refuses a forced duplicate
        // live record in the same table.
        $this->expectException(\Illuminate\Database\QueryException::class);
        BookingPayment::create([
            'booking_id' => $booking->id, 'recorded_by' => $organiser->id,
            'amount_bdt' => 1000, 'payment_method' => 'bkash', 'trx_id' => 'CROSS1',
            'status' => 'pending',
        ]);
    }

    public function test_report_admin_notes_are_stored_and_shown(): void
    {
        $admin = $this->admin();
        $speaker = $this->publishedSpeaker();
        $report = Report::create([
            'reportable_type' => Speaker::class, 'reportable_id' => $speaker->id,
            'reporter_id' => $this->organiser()->id,
            'reason' => 'ভুয়া তথ্য', 'status' => 'pending',
        ]);

        $this->actingAs($admin)->post(route('admin.reports.resolve', $report), [
            'admin_notes' => 'ফোনে যাচাই হয়েছে, ঠিক আছে।',
        ])->assertRedirect();
        $this->assertSame('resolved', $report->fresh()->status);
        $this->assertSame('ফোনে যাচাই হয়েছে, ঠিক আছে।', $report->fresh()->admin_notes);

        $this->actingAs($admin)->get(route('admin.reports.index'))
            ->assertOk()->assertSee('ফোনে যাচাই হয়েছে, ঠিক আছে।');
    }

    public function test_premium_plan_create_and_delete_guard(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.premium.plans.store'), [
            'name' => 'প্রিমিয়াম — ত্রৈমাসিক', 'price_bdt' => 1200, 'duration_days' => 90,
            'is_active' => 1, 'is_draft' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $plan = PremiumPlan::first();
        $this->assertSame('প্রিমিয়াম — ত্রৈমাসিক', $plan->name);

        // No requests: delete works.
        $this->actingAs($admin)->post(route('admin.premium.plans.destroy', $plan))
            ->assertRedirect();
        $this->assertSame(0, PremiumPlan::count());

        // With requests: deactivated instead of deleted.
        $plan = $this->premiumPlan();
        $speaker = $this->publishedSpeaker();
        PremiumRequest::create([
            'speaker_id' => $speaker->id, 'premium_plan_id' => $plan->id,
            'user_id' => $speaker->user_id, 'status' => 'rejected',
            'payment_method' => 'bkash', 'trx_id' => 'PLAN1',
        ]);
        $this->actingAs($admin)->post(route('admin.premium.plans.destroy', $plan))
            ->assertRedirect()->assertSessionHas('status');
        $this->assertSame(1, PremiumPlan::count());
        $this->assertFalse($plan->fresh()->is_active);
    }

    public function test_contact_message_delete_unread_filter_and_activity_log(): void
    {
        $admin = $this->admin();
        $unread = ContactMessage::create([
            'name' => 'প্রথমজন', 'email' => 'a@example.com', 'message' => 'হ্যালো',
        ]);
        $read = ContactMessage::create([
            'name' => 'দ্বিতীয়জন', 'email' => 'b@example.com', 'message' => 'হ্যালো',
            'read_at' => now(),
        ]);

        $this->actingAs($admin)->get(route('admin.contact.index', ['filter' => 'unread']))
            ->assertOk()->assertSee('প্রথমজন')->assertDontSee('দ্বিতীয়জন');

        $this->actingAs($admin)->post(route('admin.contact.read', $unread))
            ->assertRedirect();
        $this->assertNotNull($unread->fresh()->read_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'contact.read']);

        $this->actingAs($admin)->post(route('admin.contact.destroy', $read))
            ->assertRedirect();
        $this->assertDatabaseMissing('contact_messages', ['id' => $read->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'contact.deleted']);
    }

    public function test_guest_hitting_admin_slug_goes_to_admin_login(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
        // Public auth untouched.
        $this->get(route('organiser.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_prospect_verified_guards_and_dynamic_counts(): void
    {
        $admin = $this->admin();
        $speaker = $this->publishedSpeaker();
        $prospect = Prospect::create([
            'name' => 'প্রার্থী', 'slug' => 'prarthi-'.uniqid(),
            'status' => 'verified', 'contact_route_status' => 'found',
            'speaker_id' => $speaker->id,
        ]);

        // Cannot move a live verified prospect backwards.
        $this->actingAs($admin)->post(route('admin.prospects.status', $prospect), [
            'status' => 'contacted',
        ])->assertSessionHasErrors('status');
        $this->assertSame('verified', $prospect->fresh()->status);

        // Verified needs published too, not just verified.
        // status is not mass-assignable (audit LOW).
        $speaker->forceFill(['status' => 'draft'])->save();
        $prospect->update(['status' => 'verification_in_progress']);
        $this->actingAs($admin)->post(route('admin.prospects.status', $prospect), [
            'status' => 'verified',
        ])->assertSessionHasErrors('status');

        // Future contact-log date rejected; checklist/contact logged.
        $this->actingAs($admin)->post(route('admin.prospects.contact', $prospect), [
            'contacted_at' => today()->addDay()->toDateString(),
            'channel' => 'phone', 'outcome' => 'no_answer',
        ])->assertSessionHasErrors('contacted_at');
        $this->actingAs($admin)->post(route('admin.prospects.checklist', $prospect), [
            'step' => 'identity', 'value' => 'done',
        ])->assertRedirect();
        $this->assertDatabaseHas('activity_logs', ['action' => 'prospect.checklist']);
    }

    public function test_activity_log_search_matches_bengali_labels(): void
    {
        $admin = $this->admin();
        ActivityLog::record($admin, 'verification.reverification_started', $this->publishedSpeaker());
        ActivityLog::record($admin, 'booking.cancelled', null);

        // The filter dropdown lists every action once; a matching
        // result row adds a second occurrence of its code.
        $html = $this->actingAs($admin)->get(route('admin.activity.index', ['q' => 'পুনঃযাচাই']))
            ->assertOk()->assertSee('পুনঃযাচাই শুরু')->getContent();
        $this->assertSame(2, substr_count($html, 'verification.reverification_started'));
        $this->assertSame(1, substr_count($html, 'booking.cancelled'));
    }

    public function test_admin_import_requires_verified_published_speaker(): void
    {
        $admin = $this->admin();
        $draft = Speaker::create([
            'name' => 'খসড়া', 'slug' => 'draft-'.uniqid(),
            'fee_type' => 'negotiable', 'verified' => false, 'status' => 'draft',
        ]);
        $this->actingAs($admin)->post(route('admin.speakers.import', $draft), [
            'dates' => now()->addDays(5)->toDateString(),
        ])->assertSessionHasErrors('import');
    }
}

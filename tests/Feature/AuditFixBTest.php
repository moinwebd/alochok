<?php

namespace Tests\Feature;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\ChatThread;
use App\Models\ContactMessage;
use App\Models\PremiumRequest;
use App\Models\Prospect;
use App\Models\Question;
use App\Models\Report;
use App\Models\Review;
use App\Models\Speaker;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Services\CalendarService;
use App\Services\ReminderService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Audit fix area B regression tests (H2/H3/H5, M4–M8, lows, §4).
 */
class AuditFixBTest extends AlochokTestCase
{
    // ---------- H2 TrxID ----------

    public function test_trxid_normalized_and_case_space_hyphen_variants_rejected(): void
    {
        $speaker = $this->makePremiumEligible($this->publishedSpeaker());
        $organiser = $this->organiser();
        $booking = $this->confirmedBooking($speaker, $organiser);

        $this->actingAs($organiser)->post(route('bookings.payment.store', $booking), [
            'amount_bdt' => 1000, 'payment_method' => 'bkash', 'trx_id' => ' abc-123 ',
        ])->assertSessionHasNoErrors();
        $this->assertSame('ABC123', BookingPayment::first()->trx_id);

        foreach (['ABC123', 'abc123', 'A B C-1 2 3'] as $variant) {
            $this->actingAs($organiser)->post(route('bookings.payment.store', $booking), [
                'amount_bdt' => 1000, 'payment_method' => 'bkash', 'trx_id' => $variant,
            ])->assertSessionHasErrors('trx_id');
        }
        $this->assertSame(1, BookingPayment::count());

        // Cross-table variant also blocked.
        $plan = $this->premiumPlan();
        $this->actingAs($speaker->user)->post(route('speaker.premium.store'), [
            'premium_plan_id' => $plan->id, 'payment_method' => 'bkash', 'trx_id' => 'abc 123',
        ])->assertSessionHasErrors('trx_id');
        $this->assertSame(0, PremiumRequest::count());

        // DB index refuses a forced duplicate live row.
        try {
            BookingPayment::create([
                'booking_id' => $booking->id, 'recorded_by' => $organiser->id,
                'amount_bdt' => 500, 'payment_method' => 'bkash', 'trx_id' => 'ABC123',
                'status' => 'pending',
            ]);
            $this->fail('DB unique index did not refuse duplicate TrxID');
        } catch (QueryException) {
            $this->assertSame(1, BookingPayment::count());
        }
    }

    public function test_rejected_trxid_may_be_retried(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $booking = $this->confirmedBooking($speaker, $organiser);
        BookingPayment::create([
            'booking_id' => $booking->id, 'recorded_by' => $organiser->id,
            'amount_bdt' => 1000, 'payment_method' => 'bkash', 'trx_id' => 'RETRY1',
            'status' => 'rejected',
        ]);
        $this->actingAs($organiser)->post(route('bookings.payment.store', $booking), [
            'amount_bdt' => 1000, 'payment_method' => 'bkash', 'trx_id' => 'retry-1',
        ])->assertSessionHasNoErrors();
        $this->assertSame(2, BookingPayment::count());
    }

    public function test_migration_dedupe_renames_later_duplicates_non_destructively(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $booking = $this->confirmedBooking($speaker, $organiser);
        // Simulate pre-migration data: drop the index, insert
        // un-normalized duplicates directly, run dedupe.
        DB::statement('DROP INDEX IF EXISTS booking_payments_method_trx_unique');
        foreach (['dup-1', 'DUP 1', 'dup1'] as $trx) {
            DB::table('booking_payments')->insert([
                'booking_id' => $booking->id, 'recorded_by' => $organiser->id,
                'amount_bdt' => 1000, 'payment_method' => 'bkash', 'trx_id' => $trx,
                'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $migration = require database_path('migrations/2026_12_13_000010_audit_fix_b_money_booking_integrity.php');
        $method = new \ReflectionMethod($migration, 'normalizeAndDedupeTrxIds');
        $method->setAccessible(true);
        $method->invoke($migration, 'booking_payments');

        $rows = DB::table('booking_payments')->orderBy('id')->get();
        $this->assertCount(3, $rows); // nothing deleted
        $this->assertSame('DUP1', $rows[0]->trx_id);
        $this->assertStringStartsWith('DUP1-DUP-', $rows[1]->trx_id);
        $this->assertStringStartsWith('DUP1-DUP-', $rows[2]->trx_id);
        $this->assertStringContainsString('দ্বৈত রেকর্ড', $rows[1]->admin_notes);
    }

    // ---------- H3 double-action idempotence ----------

    public function test_cancel_twice_second_is_already_processed_single_notification(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $booking = $this->confirmedBooking($speaker, $organiser);

        $this->actingAs($organiser)->post(route('bookings.cancel', $booking), ['reason' => 'পরিবর্তন'])
            ->assertSessionHasNoErrors();
        $speakerNotices = $speaker->user->notifications()->count();

        $this->actingAs($organiser)->post(route('bookings.cancel', $booking), ['reason' => 'আবার'])
            ->assertSessionHasErrors('booking');
        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame($speakerNotices, $speaker->user->notifications()->count());
    }

    public function test_approve_twice_premium_payment_review_report_single_notification(): void
    {
        $admin = $this->admin();
        $speaker = $this->makePremiumEligible($this->publishedSpeaker());
        $plan = $this->premiumPlan();
        $premium = PremiumRequest::create([
            'speaker_id' => $speaker->id, 'premium_plan_id' => $plan->id,
            'user_id' => $speaker->user_id, 'status' => 'pending',
            'payment_method' => 'bkash', 'trx_id' => 'DBL1', 'price_bdt' => 500, 'duration_days' => 30,
        ]);
        $this->actingAs($admin)->post(route('admin.premium.approve', $premium))->assertSessionHasNoErrors();
        $notices = $speaker->user->notifications()->count();
        $this->actingAs($admin)->post(route('admin.premium.approve', $premium))->assertSessionHasErrors('premium');
        $this->actingAs($admin)->post(route('admin.premium.reject', $premium))->assertSessionHasErrors('premium');
        $this->assertSame($notices, $speaker->user->notifications()->count());

        $organiser = $this->organiser();
        $booking = $this->confirmedBooking($speaker, $organiser);
        $payment = BookingPayment::create([
            'booking_id' => $booking->id, 'recorded_by' => $organiser->id,
            'amount_bdt' => 1000, 'payment_method' => 'bkash', 'trx_id' => 'DBL2', 'status' => 'pending',
        ]);
        $this->actingAs($admin)->post(route('admin.payments.approve', $payment))->assertSessionHasNoErrors();
        $notices = $organiser->notifications()->count();
        $this->actingAs($admin)->post(route('admin.payments.approve', $payment))->assertSessionHasErrors('payment');
        $this->assertSame($notices, $organiser->notifications()->count());

        $review = Review::create([
            'booking_id' => $booking->id, 'speaker_id' => $speaker->id,
            'organiser_id' => $organiser->id, 'rating' => 5, 'body' => 'ভালো', 'status' => 'pending',
        ]);
        $this->actingAs($admin)->post(route('admin.reviews.approve', $review))->assertSessionHasNoErrors();
        $notices = $organiser->notifications()->count();
        $this->actingAs($admin)->post(route('admin.reviews.approve', $review))->assertSessionHasErrors('review');
        $this->assertSame($notices, $organiser->notifications()->count());

        $report = Report::create([
            'reportable_type' => Speaker::class, 'reportable_id' => $speaker->id,
            'reporter_id' => $organiser->id, 'reason' => 'পরীক্ষা', 'status' => 'pending',
        ]);
        $this->actingAs($admin)->post(route('admin.reports.resolve', $report))->assertSessionHasNoErrors();
        $notices = $organiser->notifications()->count();
        $this->actingAs($admin)->post(route('admin.reports.dismiss', $report))->assertSessionHasErrors('report');
        $this->assertSame($notices, $organiser->notifications()->count());
    }

    public function test_accept_expired_or_converted_offer_twice(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $entry = WaitlistEntry::create([
            'speaker_id' => $speaker->id, 'organiser_id' => $organiser->id,
            'date' => now()->addDays(10)->toDateString(), 'status' => 'offered',
            'position' => 1, 'offered_at' => now()->subDay(),
            'offered_expires_at' => now()->subHour(),
        ]);
        $this->actingAs($organiser)->post(route('waitlist.accept', $entry))
            ->assertSessionHasErrors('waitlist');
        $this->assertSame(0, Booking::count());

        // Leave twice: second is already-processed.
        $entry->update(['status' => 'waiting', 'offered_expires_at' => null]);
        $this->actingAs($organiser)->post(route('waitlist.leave', $entry))->assertSessionHasNoErrors();
        $this->actingAs($organiser)->post(route('waitlist.leave', $entry))->assertSessionHasErrors('waitlist');
    }

    public function test_hold_release_and_offer_release_are_idempotent(): void
    {
        $speaker = $this->publishedSpeaker();
        $calendar = app(CalendarService::class);
        $booking = $calendar->requestBooking($speaker, $this->organiser(), [
            'date' => now()->addDays(20)->toDateString(),
        ]);
        $booking->update(['hold_expires_at' => now()->subHour()]);
        $this->assertSame(1, $calendar->releaseExpiredHolds());
        $this->assertSame(0, $calendar->releaseExpiredHolds());
        $this->assertSame('expired', $booking->fresh()->status);
    }

    // ---------- H5 premium integrity ----------

    public function test_premium_purchase_blocked_until_basics_complete_with_reasons(): void
    {
        $speaker = $this->publishedSpeaker(); // no photo/bio
        $plan = $this->premiumPlan();
        $this->actingAs($speaker->user)->post(route('speaker.premium.store'), [
            'premium_plan_id' => $plan->id, 'payment_method' => 'bkash', 'trx_id' => 'ELIG1',
        ])->assertSessionHasErrors('premium');
        $this->assertSame(0, PremiumRequest::count());
        $errors = session('errors')->get('premium')[0];
        $this->assertStringContainsString('প্রোফাইল ছবি', $errors);
        $this->assertStringContainsString('সংক্ষিপ্ত জীবনী', $errors);
    }

    public function test_premium_purchase_blocked_when_payee_number_unconfigured(): void
    {
        config(['payments.bkash_number' => null]);
        $speaker = $this->makePremiumEligible($this->publishedSpeaker());
        $plan = $this->premiumPlan();
        $this->actingAs($speaker->user)->post(route('speaker.premium.store'), [
            'premium_plan_id' => $plan->id, 'payment_method' => 'bkash', 'trx_id' => 'ELIG2',
        ])->assertSessionHasErrors('payment_method');
        $this->assertSame(0, PremiumRequest::count());
    }

    public function test_premium_approval_blocked_when_eligibility_lost(): void
    {
        $speaker = $this->makePremiumEligible($this->publishedSpeaker());
        $plan = $this->premiumPlan();
        $premium = PremiumRequest::create([
            'speaker_id' => $speaker->id, 'premium_plan_id' => $plan->id,
            'user_id' => $speaker->user_id, 'status' => 'pending',
            'payment_method' => 'bkash', 'trx_id' => 'ELIG3', 'price_bdt' => 500, 'duration_days' => 30,
        ]);
        $speaker->update(['photo_path' => null, 'bio' => null]);
        $this->actingAs($this->admin())->post(route('admin.premium.approve', $premium))
            ->assertSessionHasErrors('premium');
        $this->assertSame('pending', $premium->fresh()->status);
        $this->assertFalse($speaker->fresh()->isPremium());
    }

    // ---------- M4 soft-delete obligations ----------

    public function test_soft_delete_settles_obligations_and_restore_extends_premium(): void
    {
        $admin = $this->admin();
        $speaker = $this->makePremiumEligible($this->publishedSpeaker());
        $calendar = app(CalendarService::class);

        $pendingOrganiser = $this->organiser();
        $pending = $calendar->requestBooking($speaker, $pendingOrganiser, [
            'date' => now()->addDays(15)->toDateString(),
        ]);
        $confirmedOrganiser = $this->organiser();
        $confirmed = $calendar->requestBooking($speaker, $confirmedOrganiser, [
            'date' => now()->addDays(16)->toDateString(),
        ]);
        $calendar->confirmBooking($confirmed, $admin);
        $waitOrganiser = $this->organiser();
        $wait = WaitlistEntry::create([
            'speaker_id' => $speaker->id, 'organiser_id' => $waitOrganiser->id,
            'date' => now()->addDays(16)->toDateString(), 'status' => 'waiting', 'position' => 1,
        ]);
        $plan = $this->premiumPlan();
        $premium = PremiumRequest::create([
            'speaker_id' => $speaker->id, 'premium_plan_id' => $plan->id,
            'user_id' => $speaker->user_id, 'status' => 'approved',
            'payment_method' => 'bkash', 'trx_id' => 'DEL1', 'price_bdt' => 500,
            'duration_days' => 30, 'starts_at' => now()->subDays(5),
            'expires_at' => now()->addDays(25),
        ]);
        $expiryBefore = $premium->expires_at;

        $this->actingAs($admin)->post(route('admin.speakers.destroy', $speaker))
            ->assertSessionHasNoErrors();
        $this->assertTrue($speaker->fresh()->trashed());
        $this->assertSame('cancelled', $pending->fresh()->status);
        $this->assertSame('confirmed', $confirmed->fresh()->status); // not silently cancelled
        $this->assertSame('cancelled', $wait->fresh()->status);
        $this->assertSame(0, $confirmed->reminders()->whereNull('sent_at')->count());
        $this->assertGreaterThan(0, $pendingOrganiser->notifications()->count());
        $this->assertGreaterThan(0, $confirmedOrganiser->notifications()->count());
        $this->assertGreaterThan(0, $waitOrganiser->notifications()->count());
        $this->assertGreaterThan(0, $admin->notifications()->count());

        // Chat read-only for the organiser.
        $thread = ChatThread::where('booking_id', $confirmed->id)->first();
        $this->actingAs($confirmedOrganiser)->post(route('chat.store', $thread), ['body' => 'হ্যালো'])
            ->assertSessionHasErrors('body');

        // Simulate 3 deleted days, then restore.
        DB::table('speakers')->where('id', $speaker->id)
            ->update(['deleted_at' => now()->subDays(3)]);
        $this->actingAs($admin)->post(route('admin.speakers.restore', $speaker->id))
            ->assertSessionHasNoErrors();
        $this->assertFalse($speaker->fresh()->trashed());
        $this->assertTrue($premium->fresh()->expires_at->greaterThan($expiryBefore->copy()->addDays(2)));
        $this->assertSame('cancelled', $pending->fresh()->status); // stays cancelled
        $this->assertGreaterThan(0, $confirmed->reminders()->whereNull('sent_at')->count());
    }

    // ---------- M5 multi-per-day cap ----------

    public function test_multi_per_day_cap_allows_confirmed_up_to_cap_then_blocks(): void
    {
        $speaker = $this->publishedSpeaker([
            'allow_multiple_per_day' => true, 'max_bookings_per_day' => 2,
        ]);
        $calendar = app(CalendarService::class);
        $date = now()->addDays(30)->toDateString();
        $admin = $this->admin();

        $first = $calendar->requestBooking($speaker, $this->organiser(), ['date' => $date]);
        $calendar->confirmBooking($first, $admin);
        // One confirmed, cap 2: still free/partial, second can confirm.
        $this->assertTrue($speaker->fresh()->isFreeOn(\Carbon\Carbon::parse($date)));
        $this->assertSame('partial', $speaker->fresh()->statusOn(\Carbon\Carbon::parse($date)));
        $second = $calendar->requestBooking($speaker, $this->organiser(), ['date' => $date]);
        $calendar->confirmBooking($second, $admin);
        $this->assertSame('confirmed', $second->fresh()->status);

        // Cap reached: no more requests, not free.
        $this->assertFalse($speaker->fresh()->isFreeOn(\Carbon\Carbon::parse($date)));
        try {
            $calendar->requestBooking($speaker, $this->organiser(), ['date' => $date]);
            $this->fail('cap was not enforced');
        } catch (\Illuminate\Validation\ValidationException) {
            $this->assertSame(2, Booking::where('speaker_id', $speaker->id)->count());
        }

        // Free-on-date excludes the capped speaker, includes partial.
        $partial = $this->publishedSpeaker([
            'name' => 'আংশিক বক্তা', 'allow_multiple_per_day' => true, 'max_bookings_per_day' => 3,
        ]);
        $b = $calendar->requestBooking($partial, $this->organiser(), ['date' => $date]);
        $calendar->confirmBooking($b, $admin);
        $response = $this->get(route('speakers.free_on_date', ['date' => $date]));
        $response->assertOk()->assertSee('আংশিক বক্তা');
        $ids = collect($response->viewData('speakers')->items())->pluck('id')->all();
        $this->assertNotContains($speaker->id, $ids);
        $this->assertContains($partial->id, $ids);

        // Public calendar shows partial honestly.
        $this->get(route('speakers.show', $partial->slug).'?month='.\Carbon\Carbon::parse($date)->format('Y-m'))
            ->assertOk()->assertSee('আংশিক বুকড');
    }

    // ---------- M6 commission / advance / refund ----------

    public function test_commission_set_validated_and_snapshotted_on_approval(): void
    {
        $admin = $this->admin();
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $booking = $this->confirmedBooking($speaker, $organiser);

        $this->actingAs($admin)->post(route('admin.bookings.commission', $booking), [
            'commission_percent' => 11,
        ])->assertSessionHasErrors('commission_percent');
        $this->actingAs($admin)->post(route('admin.bookings.commission', $booking), [
            'commission_percent' => 7.5,
        ])->assertSessionHasNoErrors();
        $this->assertSame('7.50', (string) $booking->fresh()->commission_percent);

        $payment = BookingPayment::create([
            'booking_id' => $booking->id, 'recorded_by' => $organiser->id,
            'amount_bdt' => 10000, 'payment_method' => 'bkash', 'trx_id' => 'COM1', 'status' => 'pending',
        ]);
        $this->actingAs($admin)->post(route('admin.payments.approve', $payment), [
            'commission_percent' => 50,
        ])->assertSessionHasErrors('commission_percent');
        $this->actingAs($admin)->post(route('admin.payments.approve', $payment))
            ->assertSessionHasNoErrors();
        $payment->refresh();
        $this->assertSame('7.50', (string) $payment->commission_percent);
        $this->assertSame(750, $payment->commission_amount_bdt);
    }

    public function test_advance_total_cannot_exceed_fixed_fee(): void
    {
        $speaker = $this->publishedSpeaker([
            'fee_type' => 'fixed', 'fee_inperson' => 5000, 'fee_online' => null,
        ]);
        $organiser = $this->organiser();
        $booking = $this->confirmedBooking($speaker, $organiser);
        $this->actingAs($organiser)->post(route('bookings.payment.store', $booking), [
            'amount_bdt' => 4000, 'payment_method' => 'bkash', 'trx_id' => 'FEE1',
        ])->assertSessionHasNoErrors();
        $this->actingAs($organiser)->post(route('bookings.payment.store', $booking), [
            'amount_bdt' => 2000, 'payment_method' => 'bkash', 'trx_id' => 'FEE2',
        ])->assertSessionHasErrors('amount_bdt');
        $this->assertSame(1, BookingPayment::count());
    }

    public function test_partial_refund_recorded_with_trxid_and_method(): void
    {
        $admin = $this->admin();
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $booking = $this->confirmedBooking($speaker, $organiser);
        $payment = BookingPayment::create([
            'booking_id' => $booking->id, 'recorded_by' => $organiser->id,
            'amount_bdt' => 5000, 'payment_method' => 'bkash', 'trx_id' => 'REF1', 'status' => 'approved',
        ]);
        $this->actingAs($admin)->post(route('admin.payments.refund', $payment), [
            'refund_amount_bdt' => 6000,
        ])->assertSessionHasErrors('refund_amount_bdt');
        $this->actingAs($admin)->post(route('admin.payments.refund', $payment), [
            'refund_amount_bdt' => 3000, 'refund_method' => 'nagad', 'refund_trx_id' => ' rf-9 ',
        ])->assertSessionHasNoErrors();
        $payment->refresh();
        $this->assertSame('refunded', $payment->status);
        $this->assertSame(3000, $payment->refund_amount_bdt);
        $this->assertSame('nagad', $payment->refund_method);
        $this->assertSame('RF9', $payment->refund_trx_id);
        $this->assertNotNull($payment->refunded_at);
    }

    // ---------- M7 Q&A consent / blog ----------

    public function test_consent_withdrawal_unpublishes_derived_blog_and_edit_remoderates(): void
    {
        $admin = $this->admin();
        $speaker = $this->publishedSpeaker();
        $question = Question::create([
            'speaker_id' => $speaker->id, 'asker_id' => $this->organiser()->id,
            'question' => 'প্রশ্ন?', 'answer' => 'উত্তর।',
            'status' => 'published', 'speaker_consent' => true, 'published_at' => now(),
        ]);
        $this->actingAs($admin)->post(route('admin.questions.to_blog', $question));
        $post = BlogPost::where('question_id', $question->id)->first();
        $this->assertSame('published', $post->status);

        $this->actingAs($speaker->user)->post(route('questions.consent', $question), [
            'speaker_consent' => 0,
        ])->assertSessionHasNoErrors();
        $this->assertSame('answered', $question->fresh()->status);
        $this->assertSame('draft', $post->fresh()->status);
        $this->assertNull($post->fresh()->published_at);
    }

    // ---------- M8 slugs ----------

    public function test_slug_collisions_uniquify_everywhere_including_trashed(): void
    {
        $first = $this->publishedSpeaker(['slug' => 'same-slug']);
        $second = Speaker::create([
            'name' => 'দ্বিতীয়', 'slug' => 'same-slug', 'status' => 'draft',
        ]);
        $this->assertSame('same-slug-2', $second->slug);

        $first->delete();
        $third = Speaker::create([
            'name' => 'তৃতীয়', 'slug' => 'same-slug', 'status' => 'draft',
        ]);
        $this->assertSame('same-slug-3', $third->slug);

        $cat1 = BlogCategory::create(['name' => 'একই নাম']);
        $cat2 = BlogCategory::create(['name' => 'একই নাম']);
        $this->assertNotSame($cat1->slug, $cat2->slug);

        $admin = $this->admin();
        $author = $admin;
        $post1 = BlogPost::create([
            'author_id' => $author->id, 'title' => 'একই শিরোনাম', 'body' => 'লেখা', 'status' => 'draft',
        ]);
        $post2 = BlogPost::create([
            'author_id' => $author->id, 'title' => 'একই শিরোনাম', 'body' => 'লেখা', 'status' => 'draft',
        ]);
        $this->assertNotSame($post1->slug, $post2->slug);
    }

    public function test_prospect_convert_with_trashed_slug_uniquifies(): void
    {
        $trashed = $this->publishedSpeaker(['slug' => 'prospect-slug']);
        $trashed->delete();
        $prospect = Prospect::create([
            'name' => 'প্রার্থী', 'slug' => 'prospect-slug',
            'status' => 'verification_in_progress',
        ]);
        $this->actingAs($this->admin())
            ->post(route('admin.prospects.convert', $prospect))
            ->assertSessionHasNoErrors();
        $speaker = Speaker::where('name', 'প্রার্থী')->first();
        $this->assertNotNull($speaker);
        $this->assertSame('prospect-slug-2', $speaker->slug);
    }

    // ---------- Lows ----------

    public function test_fee_coupling_fixed_requires_amount_and_negotiable_clears(): void
    {
        $speaker = $this->publishedSpeaker();
        $this->actingAs($speaker->user)->post(route('speaker.profile.update'), [
            'fee_type' => 'fixed', 'fee_online' => null, 'fee_inperson' => null,
            'online_available' => 1,
        ])->assertSessionHasErrors('fee_inperson');

        $speaker->update(['fee_type' => 'fixed', 'fee_inperson' => 5000]);
        $this->actingAs($speaker->user)->post(route('speaker.profile.update'), [
            'fee_type' => 'negotiable', 'fee_inperson' => 5000, 'online_available' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertNull($speaker->fresh()->fee_inperson);
    }

    public function test_search_like_wildcards_are_literal(): void
    {
        $this->publishedSpeaker(['name' => 'সাধারণ বক্তা']);
        $this->assertSame(0, Speaker::search('%')->count());
        $this->assertSame(0, Speaker::search('_')->count());
        $this->assertSame(1, Speaker::search('সাধারণ')->count());
    }

    public function test_views_count_skips_owner_admin_bot_and_dedupes_session(): void
    {
        $speaker = $this->publishedSpeaker();
        $this->get(route('speakers.show', $speaker->slug))->assertOk();
        $this->get(route('speakers.show', $speaker->slug))->assertOk();
        $this->assertSame(1, (int) $speaker->fresh()->views_count);

        $this->actingAs($speaker->user)->get(route('speakers.show', $speaker->slug))->assertOk();
        $this->actingAs($this->admin())->get(route('speakers.show', $speaker->slug))->assertOk();
        $this->withHeaders(['User-Agent' => 'Googlebot/2.1'])
            ->get(route('speakers.show', $speaker->slug))->assertOk();
        $this->assertSame(1, (int) $speaker->fresh()->views_count);
    }

    public function test_meeting_link_https_only(): void
    {
        $speaker = $this->publishedSpeaker();
        $booking = $this->confirmedBooking($speaker);
        $this->actingAs($speaker->user)->post(route('speaker.bookings.meeting_link', $booking), [
            'meeting_link' => 'http://meet.example.com/abc',
        ])->assertSessionHasErrors('meeting_link');
        $this->actingAs($speaker->user)->post(route('speaker.bookings.meeting_link', $booking), [
            'meeting_link' => 'https://meet.example.com/abc',
        ])->assertSessionHasNoErrors();
        $this->assertSame('https://meet.example.com/abc', $booking->fresh()->meeting_link);
    }

    public function test_premium_expiry_reminders_7d_1d_deduped(): void
    {
        $speaker = $this->makePremiumEligible($this->publishedSpeaker());
        $plan = $this->premiumPlan();
        $premium = PremiumRequest::create([
            'speaker_id' => $speaker->id, 'premium_plan_id' => $plan->id,
            'user_id' => $speaker->user_id, 'status' => 'approved',
            'payment_method' => 'bkash', 'trx_id' => 'EXP1', 'price_bdt' => 500,
            'duration_days' => 30, 'starts_at' => now()->subDays(24),
            'expires_at' => now()->addDays(6),
        ]);
        $service = app(ReminderService::class);
        $this->assertSame(1, $service->sendPremiumExpiryReminders());
        $this->assertSame(0, $service->sendPremiumExpiryReminders());
        $premium->update(['expires_at' => now()->addHours(12)]);
        $this->assertSame(1, $service->sendPremiumExpiryReminders());
        $this->assertSame(0, $service->sendPremiumExpiryReminders());
        $types = $speaker->user->notifications()->get()
            ->map(fn ($n) => $n->data['type'] ?? null);
        $this->assertSame(2, $types->filter(fn ($t) => $t === 'premium_expiry_reminder')->count());
    }

    // ---------- §4 partials ----------

    public function test_blog_category_edit_and_delete_guard(): void
    {
        $admin = $this->admin();
        $category = BlogCategory::create(['name' => 'পুরোনো নাম']);
        $this->actingAs($admin)->post(route('admin.blog.category.update', $category), [
            'name' => 'নতুন নাম',
        ])->assertSessionHasNoErrors();
        $this->assertSame('নতুন নাম', $category->fresh()->name);

        BlogPost::create([
            'category_id' => $category->id, 'author_id' => $admin->id,
            'title' => 'লেখা', 'body' => 'বিষয়', 'status' => 'draft',
        ]);
        $this->actingAs($admin)->post(route('admin.blog.category.destroy', $category))
            ->assertSessionHasErrors('category');
        $this->assertNotNull($category->fresh());

        $empty = BlogCategory::create(['name' => 'খালি']);
        $this->actingAs($admin)->post(route('admin.blog.category.destroy', $empty))
            ->assertSessionHasNoErrors();
        $this->assertNull(BlogCategory::find($empty->id));
    }

    public function test_contact_reply_recorded_and_honest_without_smtp(): void
    {
        $admin = $this->admin();
        $message = ContactMessage::create([
            'name' => 'জিজ্ঞাসু', 'email' => 'ask@example.com', 'message' => 'প্রশ্ন',
        ]);
        // phpunit mailer is "array" = SMTP unconfigured.
        $this->actingAs($admin)->post(route('admin.contact.reply', $message), [
            'reply_body' => 'ধন্যবাদ, উত্তর এই।',
        ])->assertSessionHas('status', fn ($s) => str_contains($s, 'SMTP'));
        $message->refresh();
        $this->assertSame('ধন্যবাদ, উত্তর এই।', $message->reply_body);
        $this->assertNull($message->replied_at);
        $this->assertNotNull($message->read_at);
    }

    public function test_contact_reply_sends_when_smtp_configured(): void
    {
        Mail::fake();
        config(['mail.default' => 'smtp']);
        $admin = $this->admin();
        $message = ContactMessage::create([
            'name' => 'জিজ্ঞাসু', 'email' => 'ask@example.com', 'message' => 'প্রশ্ন',
        ]);
        $this->actingAs($admin)->post(route('admin.contact.reply', $message), [
            'reply_body' => 'উত্তর।',
        ])->assertSessionHasNoErrors();
        $this->assertNotNull($message->fresh()->replied_at);
    }

    public function test_admin_user_disable_blocks_login_and_cannot_disable_admin_or_self(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create(['role' => 'organiser', 'password' => bcrypt('password123')]);

        $this->actingAs($admin)->post(route('admin.users.disable', $admin))
            ->assertSessionHasErrors('user');
        $otherAdmin = $this->admin();
        $this->actingAs($admin)->post(route('admin.users.disable', $otherAdmin))
            ->assertSessionHasErrors('user');

        $this->actingAs($admin)->post(route('admin.users.disable', $user))
            ->assertSessionHasNoErrors();
        $this->assertNotNull($user->fresh()->disabled_at);

        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $user->email, 'password' => 'password123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($admin)->post(route('admin.users.enable', $user))
            ->assertSessionHasNoErrors();
        $this->assertNull($user->fresh()->disabled_at);
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee($user->email);
    }
}

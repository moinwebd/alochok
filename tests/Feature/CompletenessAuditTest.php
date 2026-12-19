<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Booking;
use App\Models\ChatThread;
use App\Models\ContactMessage;
use App\Support\SpamGuard;
use App\Models\PremiumRequest;
use App\Models\Prospect;
use App\Models\Question;
use App\Models\Report;
use App\Models\ScheduleSlot;
use App\Models\Speaker;
use App\Models\User;
use App\Models\VerificationApplication;
use App\Models\WaitlistEntry;
use App\Services\CalendarService;
use Illuminate\Support\Facades\Storage;

/**
 * Regression tests for the 12 Dec 2026 completeness audit: flows that
 * existed on paper but a real user could not actually complete.
 */
class CompletenessAuditTest extends AlochokTestCase
{
    public function test_booking_request_opens_chat_thread(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();

        $this->actingAs($organiser)->post(route('bookings.store', $speaker->slug), [
            'date' => now()->addDays(10)->toDateString(),
        ])->assertRedirect(route('organiser.dashboard'));

        $booking = Booking::first();
        $this->assertNotNull($booking->chatThread);
        $this->actingAs($organiser)->get(route('bookings.show', $booking))
            ->assertOk()->assertSee('চ্যাট খুলুন');
        $this->actingAs($organiser)->get(route('chat.index'))->assertOk()->assertSee($speaker->name);
    }

    public function test_guest_can_report_and_owner_cannot_report_own_profile(): void
    {
        $speaker = $this->publishedSpeaker();

        $this->post(route('reports.store', $speaker->slug), [
            'reason' => 'ভুয়া প্রোফাইল মনে হচ্ছে',
        ])->assertSessionHas('status');
        $this->assertSame(1, Report::count());
        $this->assertNull(Report::first()->reporter_id);

        $this->actingAs($speaker->user)->post(route('reports.store', $speaker->slug), [
            'reason' => 'নিজের রিপোর্ট',
        ])->assertForbidden();
        $this->assertSame(1, Report::count());
    }

    public function test_waitlist_offer_holds_date_and_requested_cancel_offers(): void
    {
        $speaker = $this->publishedSpeaker();
        $calendar = app(CalendarService::class);
        $date = now()->addDays(20)->toDateString();
        $booking = $calendar->requestBooking($speaker, $this->organiser(), ['date' => $date]);
        $waiter = $this->organiser();
        $entry = WaitlistEntry::create([
            'speaker_id' => $speaker->id, 'organiser_id' => $waiter->id,
            'date' => $date, 'status' => 'waiting', 'position' => 1,
        ]);

        // Cancelling even a *requested* booking offers the date.
        $calendar->cancelBooking($booking, $booking->organiser, 'পরিকল্পনা বদলেছে');
        $this->assertSame('offered', $entry->fresh()->status);

        // A third organiser cannot take the held date.
        $this->actingAs($this->organiser())->post(route('bookings.store', $speaker->slug), [
            'date' => $date,
        ])->assertSessionHasErrors('date');

        // The offered organiser can accept it.
        $this->actingAs($waiter)->post(route('waitlist.accept', $entry))
            ->assertRedirect(route('organiser.dashboard'));
        $this->assertSame('converted', $entry->fresh()->status);
    }

    public function test_waitlist_join_validation_and_leave(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $freeDate = now()->addDays(15)->toDateString();

        // Free date: book directly instead.
        $this->actingAs($organiser)->post(route('bookings.waitlist', $speaker->slug), [
            'date' => $freeDate,
        ])->assertSessionHasErrors('date');
        // Past date rejected.
        $this->actingAs($organiser)->post(route('bookings.waitlist', $speaker->slug), [
            'date' => now()->subDay()->toDateString(),
        ])->assertSessionHasErrors('date');
        $this->assertSame(0, WaitlistEntry::count());

        $calendar = app(CalendarService::class);
        $calendar->requestBooking($speaker, $this->organiser(), ['date' => $freeDate]);
        $this->actingAs($organiser)->post(route('bookings.waitlist', $speaker->slug), [
            'date' => $freeDate,
        ])->assertSessionHas('status');
        // Duplicate join does not create a second entry.
        $this->actingAs($organiser)->post(route('bookings.waitlist', $speaker->slug), [
            'date' => $freeDate,
        ])->assertSessionHas('status');
        $this->assertSame(1, WaitlistEntry::count());

        $entry = WaitlistEntry::first();
        $this->actingAs($organiser)->post(route('waitlist.leave', $entry))->assertSessionHas('status');
        $this->assertSame('cancelled', $entry->fresh()->status);
    }

    public function test_speaker_cannot_book_waitlist_or_question_own_profile(): void
    {
        $speaker = $this->publishedSpeaker();
        $date = now()->addDays(10)->toDateString();

        $this->actingAs($speaker->user)->post(route('bookings.store', $speaker->slug), ['date' => $date])
            ->assertForbidden();
        $this->actingAs($speaker->user)->post(route('bookings.waitlist', $speaker->slug), ['date' => $date])
            ->assertForbidden();
        $this->actingAs($speaker->user)->post(route('questions.store', $speaker->slug), ['question' => 'নিজেকে প্রশ্ন'])
            ->assertForbidden();
    }

    public function test_invalid_date_inputs_do_not_500(): void
    {
        $speaker = $this->publishedSpeaker();

        $this->get('/bokta?date=garbage')->assertOk();
        $this->get('/bokta?date[]=x')->assertOk();
        $this->get('/bokta/'.$speaker->slug.'?month=garbage')->assertOk();
        $this->get('/faka-tarik?date=garbage')->assertOk();
        $this->get('/faka-tarik?date=2020-01-01')->assertOk();
        $this->actingAs($speaker->user)->get(route('speaker.dashboard').'?month=garbage')->assertOk();
        $this->actingAs($speaker->user)->get(route('speaker.premium.report').'?month[]=x')->assertOk();
    }

    public function test_multi_event_speaker_still_shows_as_free_with_pending_slot(): void
    {
        $speaker = $this->publishedSpeaker(['allow_multiple_per_day' => true]);
        $date = now()->addDays(12)->toDateString();
        app(CalendarService::class)->requestBooking($speaker, $this->organiser(), ['date' => $date]);

        $this->get('/faka-tarik?date='.$date)->assertOk()->assertSee($speaker->name);
        $this->get('/bokta?date='.$date)->assertOk()->assertSee($speaker->name);
    }

    public function test_question_notifies_speaker_and_asker_sees_answer(): void
    {
        $speaker = $this->publishedSpeaker();
        $asker = $this->organiser();

        $this->actingAs($asker)->post(route('questions.store', $speaker->slug), [
            'question' => 'মাহফিলে আসতে পারবেন?',
        ])->assertSessionHas('status');
        $this->assertSame(1, $speaker->user->notifications()->count());

        $question = Question::first();
        $this->actingAs($speaker->user)->post(route('questions.answer', $question), [
            'answer' => 'ইনশাআল্লাহ পারব।',
        ])->assertSessionHas('status');
        $this->assertSame(1, $asker->notifications()->count());

        $this->actingAs($asker)->get(route('organiser.dashboard'))
            ->assertOk()->assertSee('আমার প্রশ্ন')->assertSee('ইনশাআল্লাহ পারব।');
    }

    public function test_past_confirmed_booking_auto_completes_and_review_prompt_shows(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $booking = Booking::create([
            'speaker_id' => $speaker->id, 'organiser_id' => $organiser->id,
            'date' => now()->subDay()->toDateString(), 'status' => 'confirmed',
        ]);

        $this->artisan('bookings:complete-past')->assertOk();
        $this->assertSame('completed', $booking->fresh()->status);

        $this->actingAs($organiser)->get(route('organiser.dashboard'))
            ->assertOk()->assertSee('আপনার অভিজ্ঞতা জানান');
    }

    public function test_payment_duplicate_trxid_and_speaker_cannot_record(): void
    {
        // Only configured payee methods can be recorded (12 Dec fix).
        config(['payments.bkash_number' => '01700000001']);
        $speaker = $this->publishedSpeaker();
        $booking = $this->confirmedBooking($speaker);
        $organiser = $booking->organiser;

        $this->actingAs($speaker->user)->post(route('bookings.payment.store', $booking), [
            'amount_bdt' => 1000, 'payment_method' => 'bkash', 'trx_id' => 'TRX123',
        ])->assertForbidden();

        $this->actingAs($organiser)->post(route('bookings.payment.store', $booking), [
            'amount_bdt' => 1000, 'payment_method' => 'bkash', 'trx_id' => 'TRX123',
        ])->assertSessionHas('status');
        $this->actingAs($organiser)->post(route('bookings.payment.store', $booking), [
            'amount_bdt' => 1000, 'payment_method' => 'bkash', 'trx_id' => 'TRX123',
        ])->assertSessionHasErrors('trx_id');
    }

    public function test_login_returns_to_intended_page_and_assistant_lands_on_dashboard(): void
    {
        $organiser = User::factory()->create([
            'role' => 'organiser', 'email' => 'intended@test.local', 'password' => bcrypt('Porikkha123'),
        ]);
        $this->get(route('chat.index'))->assertRedirect(route('login'));
        $this->post(route('login.store'), [
            'email' => 'intended@test.local', 'password' => 'Porikkha123',
        ])->assertRedirect(route('chat.index'));

        $this->post(route('logout'));
        $assistant = User::factory()->create([
            'role' => 'assistant', 'email' => 'assistant@test.local', 'password' => bcrypt('Porikkha123'),
        ]);
        $this->post(route('login.store'), [
            'email' => 'assistant@test.local', 'password' => 'Porikkha123',
        ])->assertRedirect(route('speaker.dashboard'));
    }

    public function test_confirm_password_page_loads(): void
    {
        $this->actingAs($this->organiser())->get(route('password.confirm'))
            ->assertOk()->assertSee('পাসওয়ার্ড নিশ্চিত করুন');
    }

    public function test_prospect_convert_with_owner_creates_verification_application(): void
    {
        $owner = $this->speakerUser();
        $prospect = Prospect::create([
            'name' => 'প্রার্থী বক্তা', 'slug' => 'prarthi-bokta',
            'status' => 'verification_in_progress', 'contact_route_status' => 'found',
        ]);

        $this->actingAs($this->admin())->post(route('admin.prospects.convert', $prospect), [
            'owner_email' => $owner->email,
        ])->assertSessionHas('status');

        $speaker = $prospect->fresh()->speaker;
        $this->assertNotNull($speaker);
        $this->assertSame($owner->id, $speaker->user_id);
        $this->assertSame(1, VerificationApplication::where('speaker_id', $speaker->id)
            ->where('status', 'pending')->count());
        $this->assertFalse($speaker->verified);
    }

    public function test_unpublish_keeps_verification_and_republish_works(): void
    {
        $speaker = $this->publishedSpeaker();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.speakers.unpublish', $speaker))
            ->assertSessionHas('status');
        $speaker->refresh();
        $this->assertSame('draft', $speaker->status);
        $this->assertTrue($speaker->verified);

        $this->actingAs($admin)->post(route('admin.speakers.republish', $speaker))
            ->assertSessionHas('status');
        $this->assertSame('published', $speaker->fresh()->status);
    }

    public function test_admin_can_download_verification_document_others_cannot(): void
    {
        Storage::fake('private');
        Storage::disk('private')->put('verification/1/nid.pdf', 'fake-pdf');
        $speaker = $this->publishedSpeaker(['verified' => false, 'status' => 'draft']);
        $application = VerificationApplication::create([
            'speaker_id' => $speaker->id, 'user_id' => $speaker->user_id,
            'status' => 'pending', 'nid_document_path' => 'verification/1/nid.pdf',
        ]);

        $this->get(route('admin.verification.document', [$application, 'nid']))
            ->assertRedirect();
        $this->actingAs($this->organiser())
            ->get(route('admin.verification.document', [$application, 'nid']))
            ->assertForbidden();
        $this->actingAs($this->admin())
            ->get(route('admin.verification.document', [$application, 'nid']))
            ->assertOk();
    }

    public function test_import_skips_conflicts_and_imported_day_can_be_freed(): void
    {
        $speaker = $this->publishedSpeaker();
        $calendar = app(CalendarService::class);
        $taken = now()->addDays(10)->toDateString();
        $free = now()->addDays(11)->toDateString();
        $calendar->requestBooking($speaker, $this->organiser(), ['date' => $taken]);

        $report = $calendar->importBookedDatesWithReport($speaker, [
            $taken, $free, $free, 'not-a-date', now()->subDay()->toDateString(),
        ], 'ঢাকা', $this->admin());
        $this->assertSame(1, $report['imported']);
        $this->assertSame(4, $report['skipped']);

        // Imported day can be freed again through the block form.
        $this->actingAs($speaker->user)->post(route('speaker.block'), [
            'date' => $free, 'blocked' => 0,
        ])->assertSessionHas('status');
        $this->assertSame('free', ScheduleSlot::where('speaker_id', $speaker->id)
            ->whereDate('date', $free)->first()->status);

        // A pending booking day cannot be blocked away.
        $this->actingAs($speaker->user)->post(route('speaker.block'), [
            'date' => $taken, 'blocked' => 1,
        ])->assertSessionHasErrors('date');
    }

    public function test_published_question_consent_can_be_withdrawn_from_dashboard(): void
    {
        $speaker = $this->publishedSpeaker();
        $question = Question::create([
            'speaker_id' => $speaker->id, 'asker_id' => $this->organiser()->id,
            'question' => 'প্রশ্ন?', 'answer' => 'উত্তর।',
            'speaker_consent' => true, 'status' => 'published', 'published_at' => now(),
        ]);

        $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()->assertSee('প্রকাশিত প্রশ্নোত্তর')->assertSee('প্রকাশের অনুমতি তুলে নিন');

        $this->actingAs($speaker->user)->post(route('questions.consent', $question), [
            'speaker_consent' => 0,
        ])->assertSessionHas('status');
        $this->assertSame('answered', $question->fresh()->status);
    }

    public function test_blog_slug_survives_bengali_title_edit_and_qa_to_blog_is_idempotent(): void
    {
        $admin = $this->admin();
        $post = BlogPost::create([
            'author_id' => $admin->id, 'title' => 'বাংলা শিরোনাম',
            'slug' => 'bangla-lekha', 'body' => 'মূল লেখা', 'status' => 'published',
            'published_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('admin.blog.update', $post), [
            'title' => 'বাংলা শিরোনাম বদলেছে', 'body' => 'হালনাগাদ লেখা', 'status' => 'published',
        ])->assertSessionHas('status');
        $this->assertSame('bangla-lekha', $post->fresh()->slug);

        $speaker = $this->publishedSpeaker();
        $question = Question::create([
            'speaker_id' => $speaker->id, 'asker_id' => $this->organiser()->id,
            'question' => 'প্রশ্ন?', 'answer' => 'উত্তর।',
            'speaker_consent' => true, 'status' => 'published', 'published_at' => now(),
        ]);
        $this->actingAs($admin)->post(route('admin.questions.to_blog', $question))
            ->assertSessionHas('status');
        $this->actingAs($admin)->post(route('admin.questions.to_blog', $question))
            ->assertSessionHas('status');
        $this->assertSame(1, BlogPost::where('question_id', $question->id)->count());
    }

    public function test_premium_one_pending_duplicate_trx_and_renewal_extends(): void
    {
        $speaker = $this->makePremiumEligible($this->publishedSpeaker());
        $plan = $this->premiumPlan();

        $this->actingAs($speaker->user)->post(route('speaker.premium.store'), [
            'premium_plan_id' => $plan->id, 'payment_method' => 'bkash', 'trx_id' => 'PREM1',
        ])->assertSessionHas('status');
        // Second pending request (even another plan) is refused.
        $plan2 = $this->premiumPlan(['name' => 'প্রিমিয়াম — বার্ষিক', 'price_bdt' => 1000, 'duration_days' => 365]);
        $this->actingAs($speaker->user)->post(route('speaker.premium.store'), [
            'premium_plan_id' => $plan2->id, 'payment_method' => 'nagad', 'trx_id' => 'PREM2',
        ])->assertRedirect()->assertSessionHasErrors('premium');

        $admin = $this->admin();
        $first = PremiumRequest::first();
        $this->actingAs($admin)->post(route('admin.premium.approve', $first))
            ->assertSessionHas('status');
        $firstExpiry = $first->fresh()->expires_at;
        $this->assertTrue($speaker->fresh()->isPremium());

        // Renewal while premium: allowed, approval extends expiry.
        $this->actingAs($speaker->user)->post(route('speaker.premium.store'), [
            'premium_plan_id' => $plan->id, 'payment_method' => 'bkash', 'trx_id' => 'PREM3',
        ])->assertSessionHas('status');
        // Duplicate TrxID refused.
        $this->actingAs($speaker->user)->post(route('speaker.premium.store'), [
            'premium_plan_id' => $plan->id, 'payment_method' => 'bkash', 'trx_id' => 'PREM1',
        ])->assertSessionHasErrors('trx_id');

        $renewal = PremiumRequest::where('trx_id', 'PREM3')->first();
        $this->actingAs($admin)->post(route('admin.premium.approve', $renewal))
            ->assertSessionHas('status');
        $this->assertTrue($renewal->fresh()->expires_at->greaterThan($firstExpiry->copy()->addDays(29)));
    }

    public function test_contact_message_is_stored_even_without_mail(): void
    {
        $this->post(route('contact.store'), [
            'name' => 'দর্শক', 'email' => 'visitor@test.local', 'subject' => 'other', 'message' => 'আসসালামু আলাইকুম',
            'form_started_at' => SpamGuard::timestampField(now()->subSeconds(10)->timestamp),
        ])->assertSessionHas('status');
        $this->assertSame(1, ContactMessage::count());

        $this->actingAs($this->admin())->get(route('admin.contact.index'))
            ->assertOk()->assertSee('আসসালামু আলাইকুম');
    }

    public function test_organiser_assistant_can_use_speaker_area_and_selector(): void
    {
        $speaker = $this->publishedSpeaker();
        $assistant = $this->organiser();
        $speaker->update(['assistant_user_id' => $assistant->id]);

        $this->actingAs($assistant)->get(route('speaker.dashboard'))
            ->assertOk()->assertSee($speaker->name);

        // Own profile + assisted profile: selector switches context.
        $own = $this->publishedSpeaker(['user_id' => $assistant->id, 'name' => 'নিজের প্রোফাইল']);
        $this->actingAs($assistant)->get(route('speaker.dashboard', ['speaker_id' => $speaker->id]))
            ->assertOk()->assertSee('কোন প্রোফাইল চালাবেন');
    }

    public function test_admin_cannot_complete_future_booking_and_expired_hold_cannot_confirm(): void
    {
        $speaker = $this->publishedSpeaker();
        $booking = $this->confirmedBooking($speaker);
        $this->actingAs($this->admin())->post(route('admin.bookings.complete', $booking))
            ->assertRedirect()->assertSessionHasErrors('booking');
        $this->assertSame('confirmed', $booking->fresh()->status);

        $calendar = app(CalendarService::class);
        $requested = $calendar->requestBooking($speaker, $this->organiser(), [
            'date' => now()->addDays(45)->toDateString(),
        ]);
        $requested->update(['hold_expires_at' => now()->subHour()]);
        $this->actingAs($speaker->user)->post(route('speaker.bookings.confirm', $requested))
            ->assertSessionHasErrors('booking');
    }

    public function test_cancel_requires_reason(): void
    {
        $speaker = $this->publishedSpeaker();
        $booking = $this->confirmedBooking($speaker);

        $this->actingAs($booking->organiser)->post(route('bookings.cancel', $booking), [])
            ->assertSessionHasErrors('reason');
        $this->assertSame('confirmed', $booking->fresh()->status);

        $this->actingAs($booking->organiser)->post(route('bookings.cancel', $booking), [
            'reason' => 'অনুষ্ঠান স্থগিত হয়েছে',
        ])->assertSessionHas('status');
        $this->assertSame('cancelled', $booking->fresh()->status);
    }
}

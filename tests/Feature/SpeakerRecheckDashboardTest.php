<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Question;
use App\Models\ScheduleSlot;
use App\Models\User;
use App\Models\VerificationApplication;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Regression tests for the speaker-dashboard recheck batch:
 * calendar today, stale requests, premium honesty, education
 * deadlock, gallery 500, import conflicts, meeting-link notice,
 * block range and strict month parsing.
 */
class SpeakerRecheckDashboardTest extends AlochokTestCase
{
    private function makePremium($speaker): void
    {
        $plan = $this->premiumPlan();
        $speaker->premiumRequests()->create([
            'premium_plan_id' => $plan->id, 'user_id' => $speaker->user_id,
            'status' => 'approved', 'payment_method' => 'bkash',
            'trx_id' => 'PREM-'.$speaker->id, 'price_bdt' => 500,
            'duration_days' => 30, 'starts_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);
    }

    public function test_calendar_today_shows_booked_state_and_district_not_past(): void
    {
        $speaker = $this->publishedSpeaker();
        ScheduleSlot::create([
            'speaker_id' => $speaker->id, 'date' => today()->toDateString(),
            'status' => 'booked', 'district' => 'আজের-জেলা',
        ]);

        $this->actingAs($speaker->user)->get(route('speaker.calendar'))
            ->assertOk()
            ->assertSee('বুকড — আজের-জেলা', false)
            ->assertSee('আজের-জেলা')
            ->assertSee('গত'); // legend entry for past days

        // A blocked today is likewise not "past".
        $speaker2 = $this->publishedSpeaker();
        ScheduleSlot::create([
            'speaker_id' => $speaker2->id, 'date' => today()->toDateString(),
            'status' => 'blocked',
        ]);
        $this->actingAs($speaker2->user)->get(route('speaker.calendar'))
            ->assertOk()
            ->assertSee('title="বন্ধ', false);
    }

    public function test_stale_requests_excluded_from_list_and_summary(): void
    {
        $speaker = $this->publishedSpeaker();
        $mk = function (string $name, array $attrs) use ($speaker) {
            $organiser = User::factory()->create(['role' => 'organiser', 'name' => $name]);
            return Booking::create(array_merge([
                'speaker_id' => $speaker->id, 'organiser_id' => $organiser->id,
                'district' => 'ঢাকা',
            ], $attrs));
        };
        $mk('অতীত অনুরোধকারী', [
            'date' => now()->subDays(2)->toDateString(), 'status' => 'requested',
            'hold_expires_at' => now()->addDay(),
        ]);
        $mk('মেয়াদ শেষ অনুরোধকারী', [
            'date' => now()->addDays(5)->toDateString(), 'status' => 'requested',
            'hold_expires_at' => now()->subHour(),
        ]);
        $mk('চলমান অনুরোধকারী', [
            'date' => now()->addDays(6)->toDateString(), 'status' => 'requested',
            'hold_expires_at' => now()->addDays(2),
        ]);
        $mk('ভবিষ্যৎ সম্পন্ন', [
            'date' => now()->addDays(9)->toDateString(), 'status' => 'completed',
        ]);
        $mk('অতীত সম্পন্ন', [
            'date' => now()->subDays(9)->toDateString(), 'status' => 'completed',
        ]);

        $response = $this->actingAs($speaker->user)->get(route('speaker.calendar'));
        $response->assertOk()->assertSee('চলমান অনুরোধকারী');
        // Stale names may still appear in recent activity, but
        // never in the actionable requests list.
        $listedNames = $response->viewData('requests')
            ->map(fn ($b) => $b->organiser->name)->all();
        $this->assertSame(['চলমান অনুরোধকারী'], $listedNames);
        $summary = $response->viewData('summary');
        $this->assertSame(1, $summary['requested']);
        $this->assertSame(1, $summary['completed']);
        $this->assertSame(1, $response->viewData('requestsTotal'));
    }

    public function test_requests_list_capped_at_fifty_with_total_note(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        for ($i = 0; $i < 51; $i++) {
            Booking::create([
                'speaker_id' => $speaker->id, 'organiser_id' => $organiser->id,
                'date' => now()->addDays(10 + $i)->toDateString(),
                'status' => 'requested', 'hold_expires_at' => now()->addDays(2),
            ]);
        }

        $response = $this->actingAs($speaker->user)->get(route('speaker.calendar'));
        $response->assertOk()->assertSee('মোট 51টি অপেক্ষমাণ');
        $this->assertCount(50, $response->viewData('requests'));
        $this->assertSame(51, $response->viewData('requestsTotal'));
    }

    public function test_pending_questions_oldest_first(): void
    {
        $speaker = $this->publishedSpeaker();
        $asker = $this->organiser();
        $new = Question::create([
            'speaker_id' => $speaker->id, 'asker_id' => $asker->id,
            'question' => 'নতুন প্রশ্নটি', 'status' => 'pending',
        ]);
        $old = Question::create([
            'speaker_id' => $speaker->id, 'asker_id' => $asker->id,
            'question' => 'পুরোনো প্রশ্নটি', 'status' => 'pending',
        ]);
        $old->forceFill(['created_at' => now()->subDays(3)])->save();
        $new->forceFill(['created_at' => now()->subDay()])->save();

        $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['পুরোনো প্রশ্নটি', 'নতুন প্রশ্নটি']);
    }

    public function test_premium_unpublished_basics_complete_gets_honest_warning(): void
    {
        $speaker = $this->publishedSpeaker([
            'status' => 'draft', 'photo_path' => 'speakers/x.jpg',
            'bio' => 'সংক্ষিপ্ত জীবনী।', 'topics' => ['tafsir'],
        ]);
        $this->makePremium($speaker);

        $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('প্রকাশিত না হওয়া পর্যন্ত')
            ->assertDontSee('নিশ্চিত জায়গা');
    }

    public function test_sample_premium_speaker_labelled_and_never_promised_strip(): void
    {
        $speaker = $this->publishedSpeaker([
            'is_sample' => true, 'photo_path' => 'speakers/x.jpg',
            'bio' => 'সংক্ষিপ্ত জীবনী।', 'topics' => ['tafsir'],
        ]);
        $this->makePremium($speaker);

        $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('নমুনা প্রোফাইল')
            ->assertSee('কখনো জায়গা পাবে না')
            ->assertDontSee('নিশ্চিত জায়গা');
    }

    public function test_reverification_banner_shows_for_pending_and_due(): void
    {
        $speaker = $this->publishedSpeaker();
        VerificationApplication::create([
            'speaker_id' => $speaker->id, 'user_id' => $speaker->user_id,
            'status' => 'pending', 'is_reverification' => true,
        ]);

        $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('পুনঃযাচাই চলছে')
            ->assertSee('প্রকাশিতই থাকবে');

        $speaker2 = $this->publishedSpeaker(['reverify_due_at' => now()->subDay()]);
        $this->actingAs($speaker2->user)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('পুনঃযাচাইয়ের সময় হয়েছে')
            ->assertSee('প্রকাশিতই আছে');
    }

    public function test_recent_activity_labels_dates_and_dedupe(): void
    {
        $speaker = $this->publishedSpeaker();
        $date = now()->addDays(12)->toDateString();
        foreach ([
            ['type' => 'waitlist_offered', 'speaker' => 'পরীক্ষা বক্তা', 'date' => $date],
            ['type' => 'booking_requested', 'speaker' => 'পরীক্ষা বক্তা', 'date' => $date],
            ['type' => 'question_published', 'speaker' => 'পরীক্ষা বক্তা'],
        ] as $data) {
            $speaker->user->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => 'App\\Notifications\\DecisionNotification',
                'data' => $data,
            ]);
        }

        $response = $this->actingAs($speaker->user)->get(route('speaker.dashboard'));
        $response->assertOk()
            ->assertSee('আপনার পছন্দের তারিখ ফাঁকা হয়েছে')
            ->assertSee('আপনার প্রশ্নোত্তর প্রকাশিত হয়েছে')
            ->assertDontSee('নতুন বুকিং অনুরোধ এসেছে');
        // No raw ISO date as visible text (calendar day buttons
        // legitimately carry it in their data-date attribute).
        $visible = preg_replace('/data-date="[^"]*"/', '', $response->getContent());
        $this->assertStringNotContainsString($date, $visible);
    }

    public function test_get_started_pending_and_approved_no_profile_do_not_loop(): void
    {
        // Application exists but no profile is linked to this
        // account (speaker_id points at someone else's profile).
        $otherSpeaker = $this->publishedSpeaker();
        $pendingUser = $this->speakerUser();
        VerificationApplication::create([
            'speaker_id' => $otherSpeaker->id,
            'user_id' => $pendingUser->id, 'status' => 'pending',
            'step_identity' => true,
        ]);
        $this->actingAs($pendingUser)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('আবেদন যাচাই চলছে')
            ->assertDontSee('যাচাইয়ের আবেদন করুন')
            ->assertSee('যোগাযোগ করুন');

        $approvedUser = $this->speakerUser();
        VerificationApplication::create([
            'speaker_id' => $otherSpeaker->id,
            'user_id' => $approvedUser->id, 'status' => 'approved',
            'step_identity' => true, 'step_video_call' => true,
            'step_institution' => true, 'step_social' => true,
        ]);
        $this->actingAs($approvedUser)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('প্রোফাইলটি খুঁজে পাওয়া যাচ্ছে না')
            ->assertDontSee('100%')
            ->assertSee('যোগাযোগ করুন');
    }

    public function test_ten_degrees_plus_blank_row_saves_and_eleven_real_degrees_error_in_bengali(): void
    {
        $rows = collect(range(1, 10))
            ->map(fn ($i) => ['degree' => 'ডিগ্রি '.$i, 'institution' => 'প্রতিষ্ঠান '.$i])
            ->all();
        $speaker = $this->publishedSpeaker(['education' => $rows]);

        // Edit form must not render an 11th spare row at the maximum.
        $this->actingAs($speaker->user)->get(route('speaker.profile.edit'))
            ->assertOk()
            ->assertDontSee('education_rows[10][degree]', false);

        // 10 real + 1 blank (as the old form submitted) saves fine.
        $this->post(route('speaker.profile.update'), [
            'education_rows' => array_merge($rows, [['degree' => '', 'institution' => '']]),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertCount(10, $speaker->fresh()->education);

        // 11 real degrees: a clear Bengali error, not a deadlock.
        $eleven = array_merge($rows, [['degree' => 'ডিগ্রি ১১', 'institution' => 'প্রতিষ্ঠান ১১']]);
        $response = $this->post(route('speaker.profile.update'), [
            'education_rows' => $eleven,
        ]);
        $response->assertRedirect()->assertSessionHasErrors('education_rows');
        $this->assertStringContainsString(
            'সর্বোচ্চ ১০টি',
            session('errors')->first('education_rows')
        );
        $this->assertCount(10, $speaker->fresh()->education);
    }

    public function test_non_premium_gallery_upload_does_not_500_and_other_fields_save(): void
    {
        Storage::fake('public');
        $speaker = $this->publishedSpeaker();

        $this->actingAs($speaker->user)->post(route('speaker.profile.update'), [
            'designation' => 'নতুন পদবি',
            'gallery_images' => [UploadedFile::fake()->image('g.jpg')->size(50)],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $fresh = $speaker->fresh();
        $this->assertSame('নতুন পদবি', $fresh->designation);
        $this->assertEmpty($fresh->gallery_images);
    }

    public function test_topics_preserved_when_none_belong_to_current_category(): void
    {
        // Existing islamic topics, but the category was changed by
        // an admin — the form shows career topics, none ticked.
        $speaker = $this->publishedSpeaker([
            'category' => 'career', 'topics' => ['tafsir', 'hadith'],
        ]);

        $this->actingAs($speaker->user)->post(route('speaker.profile.update'), [
            'designation' => 'পরামর্শক',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(['tafsir', 'hadith'], $speaker->fresh()->topics);
    }

    public function test_import_names_conflict_dates_and_keeps_old_input(): void
    {
        $speaker = $this->publishedSpeaker();
        $conflict = now()->addDays(15)->toDateString();
        $good = now()->addDays(16)->toDateString();
        ScheduleSlot::create([
            'speaker_id' => $speaker->id, 'date' => $conflict, 'status' => 'blocked',
        ]);

        $dates = $conflict."\n".$good;
        $response = $this->actingAs($speaker->user)->post(route('speaker.import.store'), [
            'dates' => $dates, 'district' => 'ঢাকা',
        ]);
        $response->assertRedirect()
            ->assertSessionHasInput('district', 'ঢাকা')
            ->assertSessionHasInput('dates', $dates);
        $this->assertStringContainsString($conflict, session('status'));
        $this->assertSame([$conflict], session('import_report')['conflict']);
        $this->assertSame('booked', ScheduleSlot::where('speaker_id', $speaker->id)
            ->whereDate('date', $good)->first()->status);
    }

    public function test_import_zero_imported_is_reported_as_failure_with_old_input(): void
    {
        $speaker = $this->publishedSpeaker();
        $conflict = now()->addDays(15)->toDateString();
        ScheduleSlot::create([
            'speaker_id' => $speaker->id, 'date' => $conflict, 'status' => 'booked',
            'district' => 'চট্টগ্রাম',
        ]);

        $response = $this->actingAs($speaker->user)->post(route('speaker.import.store'), [
            'dates' => $conflict, 'district' => 'ঢাকা',
        ]);
        $response->assertRedirect()->assertSessionHasInput('dates', $conflict);
        $this->assertStringStartsWith('কোনো তারিখ তোলা যায়নি', session('status'));
        $this->assertStringContainsString($conflict, session('status'));
    }

    public function test_meeting_link_notifies_organiser_and_rejects_non_http(): void
    {
        $organiser = $this->organiser();
        $booking = $this->confirmedBooking($this->publishedSpeaker(), $organiser);
        $speakerUser = $booking->speaker->user;

        $baseline = $organiser->notifications()->count();
        // ftp:// is rejected with a Bengali message; nobody notified.
        $this->actingAs($speakerUser)->post(route('speaker.bookings.meeting_link', $booking), [
            'meeting_link' => 'ftp://example.com/meet',
        ])->assertRedirect()->assertSessionHasErrors('meeting_link');
        $this->assertStringContainsString(
            'https://', session('errors')->first('meeting_link'));
        $this->assertNull($booking->fresh()->meeting_link);
        $this->assertSame($baseline, $organiser->notifications()->count());

        // Setting notifies the organiser.
        $this->post(route('speaker.bookings.meeting_link', $booking), [
            'meeting_link' => 'https://meet.example.com/abc',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($baseline + 1, $organiser->notifications()->count());
        $data = $organiser->notifications()->get()
            ->firstWhere('data.type', 'meeting_link_updated')->data;
        $this->assertSame('meeting_link_updated', $data['type']);
        $this->assertSame('মিটিং লিংক দেওয়া হয়েছে', $data['title']);

        // Clearing notifies again.
        $this->post(route('speaker.bookings.meeting_link', $booking), [
            'meeting_link' => '',
        ])->assertRedirect();
        $this->assertNull($booking->fresh()->meeting_link);
        $this->assertSame($baseline + 2, $organiser->notifications()->count());
        $titles = $organiser->notifications()->get()
            ->where('data.type', 'meeting_link_updated')
            ->map(fn ($n) => $n->data['title'])->all();
        $this->assertContains('মিটিং লিংক সরিয়ে দেওয়া হয়েছে', $titles);
    }

    public function test_block_range_blocks_each_day_and_reports_conflicts(): void
    {
        $speaker = $this->publishedSpeaker();
        $start = now()->addDays(10);
        $middle = now()->addDays(11);
        $end = now()->addDays(12);
        ScheduleSlot::create([
            'speaker_id' => $speaker->id, 'date' => $middle->toDateString(),
            'status' => 'booked', 'district' => 'ঢাকা',
        ]);

        $this->actingAs($speaker->user)->post(route('speaker.block'), [
            'date' => $start->toDateString(),
            'date_to' => $end->toDateString(),
            'blocked' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertStringContainsString('2টি দিন বন্ধ করা হয়েছে', session('status'));
        $this->assertStringContainsString('1টি বাদ', session('status'));
        $this->assertStringContainsString($middle->toDateString(), session('status'));
        $statusOf = fn ($d) => ScheduleSlot::where('speaker_id', $speaker->id)
            ->whereDate('date', $d->toDateString())->first()?->status;
        $this->assertSame('blocked', $statusOf($start));
        $this->assertSame('booked', $statusOf($middle));
        $this->assertSame('blocked', $statusOf($end));

        // Reversed and over-long ranges are Bengali validation errors.
        $this->post(route('speaker.block'), [
            'date' => $end->toDateString(), 'date_to' => $start->toDateString(),
            'blocked' => 1,
        ])->assertRedirect()->assertSessionHasErrors('date_to');
        $this->post(route('speaker.block'), [
            'date' => now()->addDay()->toDateString(),
            'date_to' => now()->addDays(400)->toDateString(),
            'blocked' => 1,
        ])->assertRedirect()->assertSessionHasErrors('date_to');
    }

    public function test_month_param_is_strict_yyyy_mm_only(): void
    {
        $speaker = $this->publishedSpeaker();

        foreach (['next month', '2026-13', '2026-02-30', '+2 months', 'garbage'] as $bad) {
            $response = $this->actingAs($speaker->user)
                ->get(route('speaker.calendar', ['month' => $bad]));
            $response->assertOk();
            $this->assertSame(
                today()->startOfMonth()->toDateString(),
                $response->viewData('month')->toDateString(),
                "month={$bad} should fall back to the current month"
            );
        }

        $valid = today()->addMonths(2)->startOfMonth();
        $response = $this->get(route('speaker.calendar', [
            'month' => $valid->format('Y-m'),
        ]));
        $response->assertOk();
        $this->assertSame(
            $valid->toDateString(),
            $response->viewData('month')->toDateString()
        );
    }

    public function test_payment_record_notifies_speaker_owner_and_assistant_not_recorder(): void
    {
        config(['payments.bkash_number' => '01700000000']);
        $assistant = User::factory()->create(['role' => 'assistant']);
        $speaker = $this->publishedSpeaker(['assistant_user_id' => $assistant->id]);
        $organiser = $this->organiser();
        $booking = $this->confirmedBooking($speaker, $organiser);
        $counts = fn () => [
            $speaker->user->notifications()->count(),
            $assistant->notifications()->count(),
            $organiser->notifications()->count(),
        ];
        $before = $counts();

        $this->actingAs($organiser)->post(route('bookings.payment.store', $booking), [
            'amount_bdt' => 5000, 'payment_method' => 'bkash', 'trx_id' => 'RECHECK1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $after = $counts();
        $this->assertSame($before[0] + 1, $after[0]);
        $this->assertSame($before[1] + 1, $after[1]);
        $this->assertSame($before[2], $after[2]);
        $data = $speaker->user->notifications()->get()
            ->firstWhere('data.type', 'advance_payment_recorded')->data;
        $this->assertStringContainsString('অ্যাডমিন TrxID যাচাই', $data['body']);
    }

    public function test_dashboard_view_questions_waitlist_and_drawer_details(): void
    {
        $speaker = $this->publishedSpeaker();
        $asker = $this->organiser();
        Question::create([
            'speaker_id' => $speaker->id, 'asker_id' => $asker->id,
            'question' => 'প্রকাশিত প্রশ্ন?', 'answer' => 'প্রকাশিত উত্তর।',
            'status' => 'published', 'speaker_consent' => true,
        ]);
        $date = now()->addDays(15);
        ScheduleSlot::create([
            'speaker_id' => $speaker->id, 'date' => $date->toDateString(),
            'status' => 'booked', 'district' => 'ঢাকা',
        ]);
        \App\Models\WaitlistEntry::create([
            'speaker_id' => $speaker->id, 'organiser_id' => $asker->id,
            'date' => $date->toDateString(), 'status' => 'offered', 'position' => 7,
            'offered_expires_at' => now()->addHours(5),
        ]);

        $html = $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('id="questions"', false)
            ->assertSee('উত্তর সম্পাদনা করুন')
            ->assertSee('maxlength="5000"', false)
            ->assertSee('নিশ্চিত আসন্ন বুকিং')
            ->getContent();
        // Waitlist moved to the booking-calendar page: stored
        // position 7 displays sequentially as 1, with expiry.
        $this->get(route('speaker.calendar'))
            ->assertOk()
            ->assertSee('তালিকায় অবস্থান: 1')
            ->assertSee('সুযোগের মেয়াদ:');
        // Drawer a11y sync script ships in the layout.
        $this->assertStringContainsString("setAttribute('inert'", $html);
        $this->assertStringContainsString("setAttribute('aria-hidden', 'true')", $html);
    }
}

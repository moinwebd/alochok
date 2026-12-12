<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Question;
use App\Models\ScheduleSlot;
use App\Models\User;
use App\Models\VerificationApplication;
use App\Models\WaitlistEntry;
use App\Services\CalendarService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Regression tests for the 12 Dec speaker-dashboard fix list:
 * strict import dates, honest monthly report, photo removal,
 * fee_type null, education preservation, waitlist visibility,
 * get-started states, block range, and admin speaker powers.
 */
class SpeakerDashboardFixesTest extends AlochokTestCase
{
    public function test_import_rejects_impossible_and_relative_dates_and_reports_lines(): void
    {
        $speaker = $this->publishedSpeaker();
        $good = now()->addDays(20)->toDateString();
        $bnGood = strtr(now()->addDays(21)->toDateString(),
            ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪',
                '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
        $past = now()->subDays(3)->toDateString();

        $response = $this->actingAs($speaker->user)->post(route('speaker.import.store'), [
            'dates' => implode("\n", [$good, '2026-02-30', 'next Friday', $bnGood, $past, $good]),
        ]);

        $response->assertRedirect()->assertSessionHas('import_report');
        // Only the two real future dates were booked — 2026-02-30 was
        // NOT silently rolled over to 2 March.
        $this->assertSame(2, ScheduleSlot::where('speaker_id', $speaker->id)
            ->where('status', 'booked')->count());
        $this->assertFalse(ScheduleSlot::where('speaker_id', $speaker->id)
            ->whereDate('date', '2026-03-02')->exists());
        $report = session('import_report');
        $this->assertCount(2, $report['invalid']);
        $this->assertCount(1, $report['past']);
        $this->assertCount(1, $report['duplicate']);
        $this->assertStringContainsString('2026-02-30', session('status'));
    }

    public function test_monthly_report_labels_all_time_views_and_counts_requested(): void
    {
        $speaker = $this->publishedSpeaker(['views_count' => 123]);
        Booking::create([
            'speaker_id' => $speaker->id, 'organiser_id' => $this->organiser()->id,
            'date' => now()->addDays(5)->toDateString(), 'status' => 'requested',
            'district' => 'ঢাকা',
        ]);

        $this->actingAs($speaker->user)->get(route('speaker.premium.report'))
            ->assertOk()
            ->assertSee('সর্বমোট প্রোফাইল ভিজিট')
            ->assertSee('সব সময়ের')
            ->assertSee('অনুরোধ অপেক্ষমাণ')
            ->assertSee('অপেক্ষমাণ') // requested status, in Bengali
            ->assertDontSee('সংরক্ষিত থাকবে');
    }

    public function test_photo_can_be_removed(): void
    {
        Storage::fake('public');
        $speaker = $this->publishedSpeaker();
        Storage::disk('public')->put('speakers/'.$speaker->id.'/me.jpg', 'x');
        $speaker->update(['photo_path' => 'speakers/'.$speaker->id.'/me.jpg']);

        $this->actingAs($speaker->user)->post(route('speaker.profile.update'), [
            'remove_photo' => 1,
        ])->assertRedirect();

        $this->assertNull($speaker->fresh()->photo_path);
        Storage::disk('public')->assertMissing('speakers/'.$speaker->id.'/me.jpg');
    }

    public function test_fee_type_null_is_not_silently_saved_as_free(): void
    {
        // fee_type is NOT NULL (DB default 'negotiable'); the empty
        // placeholder must keep the current value, never become free.
        $speaker = $this->publishedSpeaker(['fee_type' => 'negotiable']);

        $this->actingAs($speaker->user)->get(route('speaker.profile.edit'))
            ->assertOk()->assertSee('ফি-এর ধরন বেছে নিন');

        $this->post(route('speaker.profile.update'), ['fee_type' => ''])
            ->assertRedirect();
        $this->assertSame('negotiable', $speaker->fresh()->fee_type);
    }

    public function test_education_rows_beyond_the_first_are_preserved(): void
    {
        $speaker = $this->publishedSpeaker(['education' => [
            ['degree' => 'কামিল', 'institution' => 'মাদ্রাসা ক'],
            ['degree' => 'দাওরায়ে হাদিস', 'institution' => 'মাদ্রাসা খ'],
        ]]);

        // Legacy single-row fields replace row 1 only.
        $this->actingAs($speaker->user)->post(route('speaker.profile.update'), [
            'education_degree' => 'ইফতা', 'education_institution' => 'মাদ্রাসা গ',
        ])->assertRedirect();
        $this->assertSame([
            ['degree' => 'ইফতা', 'institution' => 'মাদ্রাসা গ'],
            ['degree' => 'দাওরায়ে হাদিস', 'institution' => 'মাদ্রাসা খ'],
        ], $speaker->fresh()->education);

        // The edit form's row fields save every row.
        $this->post(route('speaker.profile.update'), [
            'education_rows' => [
                ['degree' => 'কামিল', 'institution' => 'মাদ্রাসা ক'],
                ['degree' => 'দাওরায়ে হাদিস', 'institution' => 'মাদ্রাসা খ'],
                ['degree' => '', 'institution' => ''],
            ],
        ])->assertRedirect();
        $this->assertCount(2, $speaker->fresh()->education);
    }

    public function test_gallery_over_four_files_is_an_error_not_a_silent_drop(): void
    {
        Storage::fake('public');
        $speaker = $this->publishedSpeaker([
            'gallery_images' => ['a.jpg', 'b.jpg', 'c.jpg'],
        ]);
        // Make the speaker premium so gallery upload is allowed.
        $plan = $this->premiumPlan();
        $speaker->premiumRequests()->create([
            'premium_plan_id' => $plan->id, 'user_id' => $speaker->user_id,
            'status' => 'approved', 'payment_method' => 'bkash', 'trx_id' => 'G1',
            'price_bdt' => 500, 'duration_days' => 30,
            'starts_at' => now(), 'expires_at' => now()->addDays(30),
        ]);

        $this->actingAs($speaker->user)->post(route('speaker.profile.update'), [
            'gallery_images' => [
                UploadedFile::fake()->image('1.jpg')->size(50),
                UploadedFile::fake()->image('2.jpg')->size(50),
            ],
        ])->assertRedirect()->assertSessionHasErrors('gallery_images');
        $this->assertCount(3, $speaker->fresh()->gallery_images);
    }

    public function test_gallery_removal_works_after_premium_expires(): void
    {
        Storage::fake('public');
        $speaker = $this->publishedSpeaker(['gallery_images' => ['a.jpg', 'b.jpg']]);
        Storage::disk('public')->put('a.jpg', 'x');

        $this->actingAs($speaker->user)->get(route('speaker.profile.edit'))
            ->assertOk()->assertSee('গ্যালারির ছবি সরান');
        $this->post(route('speaker.profile.update'), ['remove_gallery' => ['a.jpg']])
            ->assertRedirect();
        $this->assertSame(['b.jpg'], $speaker->fresh()->gallery_images);
        Storage::disk('public')->assertMissing('a.jpg');
    }

    public function test_waitlist_is_visible_on_speaker_calendar_page(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $date = now()->addDays(15)->toDateString();
        ScheduleSlot::create(['speaker_id' => $speaker->id, 'date' => $date,
            'status' => 'booked', 'district' => 'চট্টগ্রাম']);
        WaitlistEntry::create(['speaker_id' => $speaker->id,
            'organiser_id' => $organiser->id, 'date' => $date,
            'status' => 'waiting', 'position' => 1]);

        $this->actingAs($speaker->user)->get(route('speaker.calendar'))
            ->assertOk()
            ->assertSee('অপেক্ষমাণ তালিকা')
            ->assertSee($organiser->name)
            ->assertSee('চট্টগ্রাম')
            ->assertSee('তালিকায় অবস্থান: 1');
    }

    public function test_get_started_approved_but_unverified_does_not_say_profile_missing(): void
    {
        $speaker = $this->publishedSpeaker(['verified' => false, 'status' => 'draft']);
        VerificationApplication::create([
            'speaker_id' => $speaker->id, 'user_id' => $speaker->user_id,
            'status' => 'approved',
        ]);

        $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('আবেদন অনুমোদিত — প্রোফাইলের যাচাই শেষ ধাপে')
            ->assertDontSee('প্রোফাইলটি খুঁজে পাওয়া যাচ্ছে না');
    }

    public function test_assistant_is_not_offered_reapply_dead_loop(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);
        $speaker = $this->publishedSpeaker([
            'verified' => false, 'status' => 'draft',
            'assistant_user_id' => $assistant->id,
        ]);
        VerificationApplication::create([
            'speaker_id' => $speaker->id, 'user_id' => $speaker->user_id,
            'status' => 'rejected', 'rejection_reason' => 'নথি অস্পষ্ট।',
        ]);

        $this->actingAs($assistant)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('সহকারী অ্যাকাউন্ট থেকে যাচাইয়ের')
            ->assertDontSee('আবার আবেদন করুন</a>', false);
    }

    public function test_block_day_rejects_past_and_far_future_and_unblock_clears_district(): void
    {
        $speaker = $this->publishedSpeaker();

        $this->actingAs($speaker->user)->post(route('speaker.block'), [
            'date' => now()->subDay()->toDateString(), 'blocked' => 1,
        ])->assertRedirect()->assertSessionHasErrors('date');
        $this->post(route('speaker.block'), [
            'date' => now()->addMonths(25)->toDateString(), 'blocked' => 1,
        ])->assertRedirect()->assertSessionHasErrors('date');

        $date = now()->addDays(10)->toDateString();
        ScheduleSlot::create(['speaker_id' => $speaker->id, 'date' => $date,
            'status' => 'blocked', 'district' => 'ঢাকা']);
        $this->post(route('speaker.block'), ['date' => $date, 'blocked' => 0])
            ->assertRedirect();
        $slot = ScheduleSlot::where('speaker_id', $speaker->id)
            ->whereDate('date', $date)->first();
        $this->assertSame('free', $slot->status);
        $this->assertNull($slot->district);
    }

    public function test_admin_cannot_use_speaker_routes_but_can_record_payment(): void
    {
        $speaker = $this->publishedSpeaker();
        $admin = $this->admin();
        $calendar = app(CalendarService::class);
        $booking = $calendar->requestBooking($speaker, $this->organiser(), [
            'date' => now()->addDays(30)->toDateString(), 'district' => 'ঢাকা',
        ]);
        $question = Question::create([
            'speaker_id' => $speaker->id, 'asker_id' => $this->organiser()->id,
            'question' => 'প্রশ্ন?', 'status' => 'answered', 'answer' => 'উত্তর।',
        ]);

        $this->actingAs($admin)->post(route('speaker.bookings.confirm', $booking))
            ->assertForbidden();
        $this->assertSame('requested', $booking->fresh()->status);
        $this->post(route('questions.consent', $question), ['speaker_consent' => 1])
            ->assertForbidden();
        $this->post(route('questions.answer', $question), ['answer' => 'অ্যাডমিনের উত্তর'])
            ->assertForbidden();

        $confirmed = $calendar->confirmBooking($booking, $speaker->user);
        $this->post(route('speaker.bookings.meeting_link', $confirmed), [
            'meeting_link' => 'https://meet.example.com/x',
        ])->assertForbidden();

        // The explicit admin allowance for recording a payment stays.
        config(['payments.bkash_number' => '01700000000']);
        $this->post(route('bookings.payment.store', $confirmed), [
            'amount_bdt' => 1000, 'payment_method' => 'bkash', 'trx_id' => 'ADMIN1',
        ])->assertRedirect();
        $this->assertSame(1, $confirmed->payments()->count());
    }

    public function test_pending_questions_are_not_pushed_out_by_answered_ones(): void
    {
        $speaker = $this->publishedSpeaker();
        $asker = $this->organiser();
        $pending = Question::create([
            'speaker_id' => $speaker->id, 'asker_id' => $asker->id,
            'question' => 'অপেক্ষমাণ প্রশ্নটি', 'status' => 'pending',
        ]);
        for ($i = 0; $i < 30; $i++) {
            Question::create([
                'speaker_id' => $speaker->id, 'asker_id' => $asker->id,
                'question' => 'উত্তর দেওয়া প্রশ্ন '.$i, 'status' => 'answered',
                'answer' => 'উত্তর।',
            ]);
        }

        $this->actingAs($speaker->user)->get(route('speaker.dashboard'))
            ->assertOk()
            ->assertSee('অপেক্ষমাণ প্রশ্নটি')
            ->assertSee('উত্তরের অপেক্ষায় (মোট 1টি)');
    }

    public function test_reject_button_cancels_request_with_reason(): void
    {
        $speaker = $this->publishedSpeaker();
        $booking = app(CalendarService::class)->requestBooking(
            $speaker, $this->organiser(),
            ['date' => now()->addDays(20)->toDateString(), 'district' => 'ঢাকা']);

        $this->actingAs($speaker->user)->get(route('speaker.calendar'))
            ->assertOk()->assertSee('অনুরোধ বাতিল করুন');
        $this->post(route('bookings.cancel', $booking), ['reason' => 'ওই দিন ব্যস্ত আছি।'])
            ->assertRedirect();
        $this->assertSame('cancelled', $booking->fresh()->status);
    }
}

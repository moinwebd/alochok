<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\ChatThread;
use App\Models\PremiumRequest;
use App\Models\Speaker;
use App\Models\User;
use Database\Seeders\SampleSpeakerSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Regression tests for the PREMIUM/PUBLIC recheck batch: premium
 * purchase guards, report month/payment maths, public profile fee
 * and demo display, notification targets, and commission privacy.
 */
class SpeakerRecheckPremiumTest extends AlochokTestCase
{
    private function notify(User $user, array $data): string
    {
        $id = (string) Str::uuid();
        $user->notifications()->create([
            'id' => $id,
            'type' => 'App\\Notifications\\DecisionNotification',
            'data' => $data,
        ]);

        return $id;
    }

    private function booking(Speaker $speaker, User $organiser, array $overrides = []): Booking
    {
        return Booking::create(array_merge([
            'speaker_id' => $speaker->id,
            'organiser_id' => $organiser->id,
            'date' => now()->addDays(20)->toDateString(),
            'status' => 'confirmed',
            'district' => 'ঢাকা',
        ], $overrides));
    }

    private function premiumRequest(Speaker $speaker, array $overrides = []): PremiumRequest
    {
        return PremiumRequest::create(array_merge([
            'speaker_id' => $speaker->id,
            'premium_plan_id' => $this->premiumPlan()->id,
            'user_id' => $speaker->user_id,
            'status' => 'pending',
            'payment_method' => 'bkash',
            'trx_id' => 'TRX'.Str::random(8),
        ], $overrides));
    }

    // ---- 1. Premium purchase guards + index states ----

    public function test_sample_speaker_cannot_request_premium(): void
    {
        $speaker = $this->publishedSpeaker(['is_sample' => true]);
        $plan = $this->premiumPlan();

        $this->actingAs($speaker->user)->post(route('speaker.premium.store'), [
            'premium_plan_id' => $plan->id,
            'payment_method' => 'bkash',
            'trx_id' => 'SAMPLE1',
        ])->assertRedirect()->assertSessionHasErrors('premium');
        $this->assertSame(0, PremiumRequest::count());

        $this->actingAs($speaker->user)->get(route('speaker.premium.index'))
            ->assertOk()
            ->assertSee('নমুনা প্রোফাইলের জন্য প্রিমিয়াম কেনা যায় না')
            ->assertDontSee('অনুরোধ পাঠান');
    }

    public function test_unpublished_verified_speaker_cannot_request_premium(): void
    {
        $speaker = $this->publishedSpeaker(['status' => 'draft']);
        $plan = $this->premiumPlan();

        $this->actingAs($speaker->user)->post(route('speaker.premium.store'), [
            'premium_plan_id' => $plan->id,
            'payment_method' => 'bkash',
            'trx_id' => 'DRAFT1',
        ])->assertRedirect()->assertSessionHasErrors('premium');
        $this->assertSame(0, PremiumRequest::count());

        $this->actingAs($speaker->user)->get(route('speaker.premium.index'))
            ->assertOk()
            ->assertSee('আগে প্রোফাইল প্রকাশ করুন')
            ->assertDontSee('অনুরোধ পাঠান');
    }

    public function test_assistant_cannot_request_premium_for_published_speaker(): void
    {
        // Audit H7 (was: assistant could buy premium): premium is
        // the speaker's own money decision — owner only.
        $assistant = User::factory()->create(['role' => 'assistant']);
        $speaker = $this->makePremiumEligible($this->publishedSpeaker(['assistant_user_id' => $assistant->id]));
        $plan = $this->premiumPlan();

        $this->actingAs($assistant)->post(route('speaker.premium.store'), [
            'premium_plan_id' => $plan->id,
            'payment_method' => 'nagad',
            'trx_id' => 'ASSIST1',
        ])->assertRedirect(route('speaker.dashboard'))->assertSessionHasErrors('premium');
        $this->assertSame(0, PremiumRequest::count());
    }

    public function test_pending_request_warns_and_hides_the_form(): void
    {
        $speaker = $this->publishedSpeaker();
        $this->premiumRequest($speaker, ['status' => 'pending']);

        $this->actingAs($speaker->user)->get(route('speaker.premium.index'))
            ->assertOk()
            ->assertSee('একটি প্রিমিয়াম অনুরোধ ইতিমধ্যে')
            ->assertSee('অপেক্ষমাণ')
            ->assertDontSee('>অনুরোধ পাঠান</button>', false);
    }

    public function test_expired_premium_is_shown_as_expired_not_approved(): void
    {
        $speaker = $this->publishedSpeaker();
        $this->premiumRequest($speaker, [
            'status' => 'approved',
            'starts_at' => now()->subDays(40),
            'expires_at' => now()->subDays(10),
        ]);

        $this->actingAs($speaker->user)->get(route('speaker.premium.index'))
            ->assertOk()
            ->assertSee('মেয়াদ শেষ হয়েছে — নবায়ন করুন')
            ->assertSee('অবস্থা: <strong>মেয়াদ শেষ</strong>', false)
            ->assertDontSee('অবস্থা: <strong>অনুমোদিত</strong>', false);
    }

    public function test_no_active_plans_shows_bengali_empty_state_and_no_internal_name(): void
    {
        $speaker = $this->publishedSpeaker();

        $this->actingAs($speaker->user)->get(route('speaker.premium.index'))
            ->assertOk()
            ->assertSee('কোনো প্রিমিয়াম প্ল্যান সক্রিয় নেই')
            ->assertSee('লাইভের আগে আসল মূল্য চূড়ান্ত হবে')
            ->assertDontSee('Moin');
    }

    public function test_premium_pagination_is_bengali(): void
    {
        $speaker = $this->publishedSpeaker();
        for ($i = 0; $i < 11; $i++) {
            $this->premiumRequest($speaker, ['status' => 'rejected']);
        }

        $this->actingAs($speaker->user)->get(route('speaker.premium.index'))
            ->assertOk()
            ->assertSee('পরের পাতা')
            ->assertSee('পাতা ১ / ২')
            ->assertDontSee('Next');
    }

    // ---- 2. Monthly report ----

    public function test_report_approved_advance_excludes_cancelled_and_expired_bookings(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $date = today()->startOfMonth()->addDays(2)->toDateString();

        foreach ([['confirmed', 1000], ['cancelled', 5000], ['expired', 7000]] as [$status, $amount]) {
            $booking = $this->booking($speaker, $organiser, ['date' => $date, 'status' => $status]);
            BookingPayment::create([
                'booking_id' => $booking->id,
                'recorded_by' => $organiser->id,
                'amount_bdt' => $amount,
                'payment_method' => 'bkash',
                'trx_id' => 'PAY'.$amount,
                'status' => 'approved',
            ]);
        }

        $this->actingAs($speaker->user)->get(route('speaker.premium.report'))
            ->assertOk()
            ->assertSee('৳1,000')
            ->assertDontSee('৳13,000')
            ->assertDontSee('৳6,000');
    }

    public function test_report_month_param_is_strict_and_heading_is_bengali(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 12)->startOfDay());
        $speaker = $this->publishedSpeaker();

        foreach (['2026-02-30', 'garbage', '2027-01', '2026-13'] as $bad) {
            $this->actingAs($speaker->user)
                ->get(route('speaker.premium.report', ['month' => $bad]))
                ->assertOk()
                ->assertSee('ডিসেম্বর ২০২৬')
                ->assertDontSee('মার্চ ২০২৬');
        }

        $this->actingAs($speaker->user)
            ->get(route('speaker.premium.report', ['month' => '2026-11']))
            ->assertOk()
            ->assertSee('নভেম্বর ২০২৬');
    }

    public function test_report_booking_list_is_capped_with_a_note(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $date = today()->startOfMonth()->addDays(2)->toDateString();
        for ($i = 0; $i < 55; $i++) {
            $this->booking($speaker, $organiser, ['date' => $date, 'district' => 'জেলা-'.$i]);
        }

        $this->actingAs($speaker->user)->get(route('speaker.premium.report'))
            ->assertOk()
            ->assertSee('মোট 55টি বুকিং')
            ->assertSee('প্রথম 50টি দেখানো হচ্ছে');
    }

    // ---- 4. Public profile fees + demos ----

    public function test_public_profile_shows_fee_amounts_when_set(): void
    {
        $speaker = $this->publishedSpeaker([
            'fee_type' => 'fixed', 'fee_online' => 3000, 'fee_inperson' => 5000,
            'online_available' => true,
        ]);
        $this->get(route('speakers.show', $speaker->slug))
            ->assertOk()
            ->assertSee('সরাসরি ফি: ৳5,000')
            ->assertSee('অনলাইন ফি: ৳3,000');

        // Online fee is irrelevant when the speaker is not online.
        $speaker->update(['online_available' => false]);
        $this->get(route('speakers.show', $speaker->slug))
            ->assertSee('সরাসরি ফি: ৳5,000')
            ->assertDontSee('অনলাইন ফি:');

        // Free profiles never show amounts, even if stale values exist.
        $free = $this->publishedSpeaker([
            'fee_type' => 'free', 'fee_online' => 3000, 'fee_inperson' => 5000,
            'online_available' => true,
        ]);
        $this->get(route('speakers.show', $free->slug))
            ->assertOk()
            ->assertDontSee('সরাসরি ফি:')
            ->assertDontSee('অনলাইন ফি:');
    }

    public function test_second_demo_video_is_shown_like_the_first(): void
    {
        $speaker = $this->publishedSpeaker([
            'demo_video_url' => null,
            'demo_video_url_2' => 'https://www.youtube.com/watch?v=secondvid1',
        ]);

        $this->get(route('speakers.show', $speaker->slug))
            ->assertOk()
            ->assertSee('আলোচনার ডেমো')
            ->assertSee('youtube-nocookie.com/embed/secondvid1', false);
    }

    public function test_extra_only_premium_demo_shows_section_but_stays_gated_for_free(): void
    {
        $extra = 'https://example.com/extra-demo-3';
        $premium = $this->publishedSpeaker(['demo_video_url_3' => $extra]);
        $this->premiumRequest($premium, [
            'status' => 'approved',
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDays(29),
        ]);

        $this->get(route('speakers.show', $premium->slug))
            ->assertOk()
            ->assertSee('আলোচনার ডেমো')
            ->assertSee('বাড়তি ডেমো ভিডিও দেখুন')
            ->assertSee($extra, false);

        $free = $this->publishedSpeaker(['demo_video_url_3' => $extra]);
        $this->get(route('speakers.show', $free->slug))
            ->assertOk()
            ->assertDontSee($extra, false)
            ->assertDontSee('আলোচনার ডেমো');
    }

    // ---- 5. Sample seeder passwords ----

    public function test_sample_accounts_do_not_have_a_known_password(): void
    {
        (new SampleSpeakerSeeder)->run();

        $samples = User::where('email', 'like', '%@sample.alochok.test')
            ->orWhere('email', 'sample-organiser@alochok.test')->get();
        $this->assertNotEmpty($samples);
        foreach ($samples as $user) {
            $this->assertFalse(Hash::check('password', $user->password), $user->email);
        }
    }

    // ---- 6. Notification targets ----

    public function test_question_asked_notification_goes_to_dashboard_questions(): void
    {
        $speaker = $this->publishedSpeaker();
        $id = $this->notify($speaker->user, ['type' => 'question_asked', 'speaker_id' => $speaker->id]);

        $this->actingAs($speaker->user)->get(route('notifications.open', $id))
            ->assertRedirect(route('speaker.dashboard').'#questions');
    }

    public function test_former_assistant_booking_and_chat_notifications_fall_back(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);
        $speaker = $this->publishedSpeaker(['assistant_user_id' => $assistant->id]);
        $organiser = $this->organiser();
        $booking = $this->booking($speaker, $organiser);
        $thread = ChatThread::create([
            'speaker_id' => $speaker->id, 'organiser_id' => $organiser->id,
            'booking_id' => $booking->id, 'subject' => 'বুকিং',
            'last_message_at' => now(),
        ]);

        // Assistant is removed after the notifications were sent.
        $speaker->update(['assistant_user_id' => null]);

        $bookingNotice = $this->notify($assistant, ['type' => 'booking_confirmed', 'booking_id' => $booking->id]);
        $this->actingAs($assistant)->get(route('notifications.open', $bookingNotice))
            ->assertRedirect(route('speaker.dashboard'));

        $chatNotice = $this->notify($assistant, ['type' => 'chat_message', 'thread_id' => $thread->id]);
        $this->actingAs($assistant)->get(route('notifications.open', $chatNotice))
            ->assertRedirect(route('speaker.dashboard'));
    }

    public function test_non_party_booking_notification_falls_back_but_party_still_works(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $booking = $this->booking($speaker, $organiser);
        $thread = ChatThread::create([
            'speaker_id' => $speaker->id, 'organiser_id' => $organiser->id,
            'booking_id' => $booking->id, 'subject' => 'বুকিং',
            'last_message_at' => now(),
        ]);

        $outsider = $this->organiser();
        $notice = $this->notify($outsider, ['type' => 'booking_confirmed', 'booking_id' => $booking->id]);
        $this->actingAs($outsider)->get(route('notifications.open', $notice))
            ->assertRedirect(route('organiser.dashboard'));

        $own = $this->notify($organiser, ['type' => 'booking_confirmed', 'booking_id' => $booking->id]);
        $this->actingAs($organiser)->get(route('notifications.open', $own))
            ->assertRedirect(route('bookings.show', $booking->id));

        $chat = $this->notify($organiser, ['type' => 'chat_message', 'thread_id' => $thread->id]);
        $this->actingAs($organiser)->get(route('notifications.open', $chat))
            ->assertRedirect(route('chat.show', $thread->id));
    }

    public function test_unknown_type_external_url_is_ignored(): void
    {
        $organiser = $this->organiser();

        foreach (['https://evil.example/phish', '//evil.example/phish', 'javascript:alert(1)'] as $url) {
            $id = $this->notify($organiser, ['type' => 'something_unknown', 'url' => $url]);
            $this->actingAs($organiser)->get(route('notifications.open', $id))
                ->assertRedirect(route('notifications.index'));
        }

        $id = $this->notify($organiser, ['type' => 'something_unknown', 'url' => '/kothao']);
        $this->actingAs($organiser)->get(route('notifications.open', $id))
            ->assertRedirect(url('/kothao'));
    }

    // ---- 7. Booking commission privacy ----

    public function test_commission_hidden_from_organiser_and_assistant_but_not_speaker_or_admin(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);
        $speaker = $this->publishedSpeaker(['assistant_user_id' => $assistant->id]);
        $organiser = $this->organiser();
        $booking = $this->booking($speaker, $organiser, ['commission_percent' => 10]);
        BookingPayment::create([
            'booking_id' => $booking->id,
            'recorded_by' => $organiser->id,
            'amount_bdt' => 1000,
            'payment_method' => 'bkash',
            'trx_id' => 'TRX-COMMISSION-1',
            'status' => 'approved',
            'commission_percent' => 10,
            'commission_amount_bdt' => 100,
        ]);

        $this->actingAs($organiser)->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('TRXCOMMISSION1') // stored normalized (H2)
            ->assertDontSee('>কমিশন (খসড়া)</dt>', false)
            ->assertDontSee('কমিশন (খসড়া):');

        // Audit H7 (was: assistant kept the TrxID): payment records
        // and commission are both hidden from the assistant.
        $this->actingAs($assistant)->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertDontSee('TRXCOMMISSION1') // normalized form, still hidden (H2+H7)
            ->assertDontSee('>কমিশন (খসড়া)</dt>', false)
            ->assertDontSee('কমিশন (খসড়া):');

        $this->actingAs($speaker->user)->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('>কমিশন (খসড়া)</dt>', false)
            ->assertSee('কমিশন (খসড়া):');

        $this->actingAs($this->admin())->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('কমিশন (খসড়া)');
    }
}

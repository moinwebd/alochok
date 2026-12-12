<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Question;
use App\Models\ScheduleSlot;
use App\Models\Speaker;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Services\CalendarService;
use App\Services\ChatService;
use App\Support\DashboardContext;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Regression tests for the speaker-area recheck, batch CORE:
 * Dhaka timezone, confirm-time double-booking guard, waitlist
 * offer on unblock, refund-decision notice on cancel, question
 * consent / first-answer rules, admin chat unread, and the
 * dashboard badge/menu state.
 */
class SpeakerRecheckCoreTest extends AlochokTestCase
{
    private function contextFor(User $user, ?string $area = null): DashboardContext
    {
        $request = Request::create('/chat');
        $request->setUserResolver(fn () => $user);

        return new DashboardContext($user, $request, $area);
    }

    private function requestedBooking(Speaker $speaker, int $daysAhead = 20): Booking
    {
        return app(CalendarService::class)->requestBooking($speaker, $this->organiser(), [
            'date' => now()->addDays($daysAhead)->toDateString(),
            'district' => 'ঢাকা',
        ]);
    }

    private function slotFor(Speaker $speaker, Booking $booking): ScheduleSlot
    {
        return ScheduleSlot::where('speaker_id', $speaker->id)
            ->whereDate('date', $booking->date->toDateString())->firstOrFail();
    }

    private function notificationsOfType(User $user, string $type): int
    {
        return $user->notifications()->get()
            ->filter(fn ($n) => ($n->data['type'] ?? null) === $type)
            ->count();
    }

    public function test_app_timezone_is_dhaka(): void
    {
        $this->assertSame('Asia/Dhaka', config('app.timezone'));
    }

    // ---- 2. confirmBooking double-booking guard ----

    public function test_confirm_rejected_when_day_was_blocked_after_request(): void
    {
        $speaker = $this->publishedSpeaker();
        $booking = $this->requestedBooking($speaker);
        $this->slotFor($speaker, $booking)
            ->update(['status' => 'blocked', 'booking_id' => null]);

        try {
            app(CalendarService::class)->confirmBooking($booking, $speaker->user);
            $this->fail('Blocked day must not be confirmable.');
        } catch (ValidationException) {
            $this->assertSame('requested', $booking->fresh()->status);
        }
    }

    public function test_confirm_rejected_when_another_booking_confirmed_same_day(): void
    {
        $speaker = $this->publishedSpeaker(); // single-event per day
        $booking = $this->requestedBooking($speaker);
        $other = Booking::create([
            'speaker_id' => $speaker->id,
            'organiser_id' => $this->organiser()->id,
            'date' => $booking->date->toDateString(),
            'status' => 'confirmed',
            'district' => 'ঢাকা',
        ]);
        $this->slotFor($speaker, $booking)
            ->update(['status' => 'booked', 'booking_id' => $other->id]);

        try {
            app(CalendarService::class)->confirmBooking($booking, $speaker->user);
            $this->fail('Second confirmation on a single-event day must fail.');
        } catch (ValidationException) {
            $this->assertSame('requested', $booking->fresh()->status);
            $this->assertSame('confirmed', $other->fresh()->status);
        }
    }

    public function test_confirm_rejected_when_slot_imported_as_booked(): void
    {
        $speaker = $this->publishedSpeaker();
        $booking = $this->requestedBooking($speaker);
        $this->slotFor($speaker, $booking)->update([
            'status' => 'booked', 'booking_id' => null, 'note' => 'imported',
        ]);

        $this->expectException(ValidationException::class);
        app(CalendarService::class)->confirmBooking($booking, $speaker->user);
    }

    public function test_multiple_per_day_speaker_can_confirm_two_same_day(): void
    {
        $speaker = $this->publishedSpeaker(['allow_multiple_per_day' => true]);
        $calendar = app(CalendarService::class);
        $date = now()->addDays(20)->toDateString();
        $first = $calendar->requestBooking($speaker, $this->organiser(), [
            'date' => $date, 'district' => 'ঢাকা',
        ]);
        $second = $calendar->requestBooking($speaker, $this->organiser(), [
            'date' => $date, 'district' => 'ঢাকা',
        ]);

        $calendar->confirmBooking($first, $speaker->user);
        $calendar->confirmBooking($second, $speaker->user);

        $this->assertSame('confirmed', $first->fresh()->status);
        $this->assertSame('confirmed', $second->fresh()->status);
    }

    // ---- 3. unblock offers the freed date to the waitlist ----

    public function test_unblocking_blocked_day_offers_date_to_waitlist(): void
    {
        $speaker = $this->publishedSpeaker();
        $date = now()->addDays(15);
        ScheduleSlot::create([
            'speaker_id' => $speaker->id, 'date' => $date->toDateString(),
            'status' => 'blocked',
        ]);
        $entry = WaitlistEntry::create([
            'speaker_id' => $speaker->id,
            'organiser_id' => $this->organiser()->id,
            'date' => $date->toDateString(),
            'status' => 'waiting', 'position' => 1,
        ]);

        app(CalendarService::class)->setBlocked($speaker, $date->copy(), false, $speaker->user);

        $this->assertSame('offered', $entry->fresh()->status);
        $slot = ScheduleSlot::where('speaker_id', $speaker->id)
            ->whereDate('date', $date->toDateString())->first();
        $this->assertSame('pending', $slot->status);
        $this->assertSame('waitlist_offer:'.$entry->id, $slot->note);
    }

    public function test_unblocking_imported_day_offers_date_to_waitlist(): void
    {
        $speaker = $this->publishedSpeaker();
        $date = now()->addDays(15);
        ScheduleSlot::create([
            'speaker_id' => $speaker->id, 'date' => $date->toDateString(),
            'status' => 'booked', 'booking_id' => null, 'note' => 'imported',
        ]);
        $entry = WaitlistEntry::create([
            'speaker_id' => $speaker->id,
            'organiser_id' => $this->organiser()->id,
            'date' => $date->toDateString(),
            'status' => 'waiting', 'position' => 1,
        ]);

        app(CalendarService::class)->setBlocked($speaker, $date->copy(), false, $speaker->user);

        $this->assertSame('offered', $entry->fresh()->status);
    }

    public function test_unblocking_already_free_day_does_not_offer_to_waitlist(): void
    {
        $speaker = $this->publishedSpeaker();
        $date = now()->addDays(15);
        ScheduleSlot::create([
            'speaker_id' => $speaker->id, 'date' => $date->toDateString(),
            'status' => 'free',
        ]);
        $entry = WaitlistEntry::create([
            'speaker_id' => $speaker->id,
            'organiser_id' => $this->organiser()->id,
            'date' => $date->toDateString(),
            'status' => 'waiting', 'position' => 1,
        ]);

        app(CalendarService::class)->setBlocked($speaker, $date->copy(), false, $speaker->user);

        $this->assertSame('waiting', $entry->fresh()->status);
        $slot = ScheduleSlot::where('speaker_id', $speaker->id)
            ->whereDate('date', $date->toDateString())->first();
        $this->assertSame('free', $slot->status);
    }

    // ---- 4. cancel with approved payment notifies admins ----

    public function test_cancel_with_approved_payment_notifies_admins_of_refund_decision(): void
    {
        $admin = $this->admin();
        $speaker = $this->publishedSpeaker();
        $booking = $this->confirmedBooking($speaker);
        BookingPayment::create([
            'booking_id' => $booking->id,
            'recorded_by' => $booking->organiser_id,
            'amount_bdt' => 5000,
            'payment_method' => 'bkash',
            'trx_id' => 'CORETRX1',
            'status' => 'approved',
        ]);
        $this->assertSame(0, $this->notificationsOfType($admin, 'payment_refund_decision'));

        app(CalendarService::class)->cancelBooking($booking, $booking->organiser, 'পরিকল্পনা বদলেছে।');

        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame(1, $this->notificationsOfType($admin, 'payment_refund_decision'));
    }

    public function test_cancel_without_approved_payment_sends_no_refund_notice(): void
    {
        $admin = $this->admin();
        $speaker = $this->publishedSpeaker();
        $booking = $this->confirmedBooking($speaker);
        BookingPayment::create([
            'booking_id' => $booking->id,
            'recorded_by' => $booking->organiser_id,
            'amount_bdt' => 5000,
            'payment_method' => 'bkash',
            'trx_id' => 'CORETRX2',
            'status' => 'pending',
        ]);

        app(CalendarService::class)->cancelBooking($booking, $booking->organiser);

        $this->assertSame(0, $this->notificationsOfType($admin, 'payment_refund_decision'));
    }

    // ---- 5. question consent + first-answer notification ----

    public function test_consent_cannot_be_given_on_pending_or_rejected_question(): void
    {
        $speaker = $this->publishedSpeaker();
        foreach (['pending', 'rejected'] as $status) {
            $question = Question::create([
                'speaker_id' => $speaker->id,
                'asker_id' => $this->organiser()->id,
                'question' => 'প্রশ্ন?',
                'status' => $status,
                'speaker_consent' => false,
            ]);

            $this->actingAs($speaker->user)
                ->post(route('questions.consent', $question), ['speaker_consent' => 1])
                ->assertRedirect()->assertSessionHasErrors('speaker_consent');
            $this->assertFalse((bool) $question->fresh()->speaker_consent);
        }

        // Withdrawing is always allowed, even on a pending question.
        $pending = Question::where('status', 'pending')->first();
        $pending->update(['speaker_consent' => true]);
        $this->actingAs($speaker->user)
            ->post(route('questions.consent', $pending), ['speaker_consent' => 0])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertFalse((bool) $pending->fresh()->speaker_consent);

        // Answered questions can still consent.
        $answered = Question::create([
            'speaker_id' => $speaker->id,
            'asker_id' => $this->organiser()->id,
            'question' => 'প্রশ্ন?',
            'answer' => 'উত্তর।',
            'status' => 'answered',
            'speaker_consent' => false,
        ]);
        $this->actingAs($speaker->user)
            ->post(route('questions.consent', $answered), ['speaker_consent' => 1])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue((bool) $answered->fresh()->speaker_consent);
    }

    public function test_asker_notified_only_on_first_answer_not_on_edits(): void
    {
        $speaker = $this->publishedSpeaker();
        $asker = $this->organiser();
        $question = Question::create([
            'speaker_id' => $speaker->id,
            'asker_id' => $asker->id,
            'question' => 'প্রশ্ন?',
            'status' => 'pending',
        ]);

        $this->actingAs($speaker->user)
            ->post(route('questions.answer', $question), ['answer' => 'প্রথম উত্তর।'])
            ->assertRedirect();
        $this->assertSame(1, $this->notificationsOfType($asker, 'question_answered'));

        $this->actingAs($speaker->user)
            ->post(route('questions.answer', $question), ['answer' => 'সংশোধিত উত্তর।'])
            ->assertRedirect();
        $this->assertSame('সংশোধিত উত্তর।', $question->fresh()->answer);
        $this->assertSame(1, $this->notificationsOfType($asker, 'question_answered'));
    }

    // ---- 7. admin chat messages + speaker-side notification rule ----

    public function test_admin_message_counts_unread_for_speaker_side_and_clears_on_open(): void
    {
        $speaker = $this->publishedSpeaker();
        $assistant = User::factory()->create(['role' => 'assistant']);
        $speaker->update(['assistant_user_id' => $assistant->id]);
        $organiser = $this->organiser();
        $admin = $this->admin();
        $chat = app(ChatService::class);
        $thread = $chat->threadFor($speaker, $organiser);

        $chat->send($thread, $admin, 'অ্যাডমিনের বার্তা');

        $this->assertSame(1, $this->contextFor($speaker->user)->unreadChatMessages());
        $this->assertSame(1, $this->contextFor($assistant)->unreadChatMessages());
        $this->assertSame(1, $this->contextFor($organiser)->unreadChatMessages());
        $this->assertSame(0, $this->contextFor($admin)->unreadChatMessages());

        // The chat list shows the unread count to the speaker side.
        $this->actingAs($speaker->user)->get(route('chat.index'))
            ->assertOk()->assertSee('1টি নতুন');

        // Speaker side opening the thread marks the admin message
        // read for that side only.
        $this->actingAs($assistant)->get(route('chat.show', $thread))->assertOk();
        $this->assertSame(0, $this->contextFor($speaker->user)->unreadChatMessages());
        $this->assertSame(0, $this->contextFor($assistant)->unreadChatMessages());
        $this->assertSame(1, $this->contextFor($organiser)->unreadChatMessages());

        $this->actingAs($organiser)->get(route('chat.show', $thread))->assertOk();
        $this->assertSame(0, $this->contextFor($organiser)->unreadChatMessages());
    }

    public function test_speaker_side_sender_does_not_notify_other_speaker_side_member(): void
    {
        $speaker = $this->publishedSpeaker();
        $assistant = User::factory()->create(['role' => 'assistant']);
        $speaker->update(['assistant_user_id' => $assistant->id]);
        $organiser = $this->organiser();
        $chat = app(ChatService::class);
        $thread = $chat->threadFor($speaker, $organiser);

        // Owner writes: organiser notified, assistant NOT (shared
        // side — the assistant's badge can never show it).
        $chat->send($thread, $speaker->user, 'বক্তার বার্তা');
        $this->assertSame(1, $this->notificationsOfType($organiser, 'chat_message'));
        $this->assertSame(0, $this->notificationsOfType($assistant, 'chat_message'));
        $this->assertSame(0, $this->contextFor($assistant)->unreadChatMessages());
        $this->assertSame(1, $this->contextFor($organiser)->unreadChatMessages());

        // Assistant writes: organiser still notified, owner NOT.
        $chat->send($thread->fresh(), $assistant, 'সহকারীর বার্তা');
        $this->assertSame(0, $this->notificationsOfType($speaker->user, 'chat_message'));
        $this->assertSame(2, $this->contextFor($organiser)->unreadChatMessages());
    }

    // ---- 8. dashboard badge + menu ----

    public function test_pending_requests_badge_excludes_stale_requests(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $make = fn (array $extra) => Booking::create(array_merge([
            'speaker_id' => $speaker->id,
            'organiser_id' => $organiser->id,
            'date' => now()->addDays(10)->toDateString(),
            'status' => 'requested',
            'district' => 'ঢাকা',
        ], $extra));

        $make(['hold_expires_at' => now()->addHours(10)]);   // actionable
        $make(['hold_expires_at' => null]);                  // actionable
        $make(['hold_expires_at' => now()->subHour()]);      // hold expired
        $make([                                              // date passed
            'date' => now()->subDay()->toDateString(),
            'hold_expires_at' => now()->addHours(10),
        ]);

        $this->assertSame(2, $this->contextFor($speaker->user, 'speaker')->pendingRequests());
    }

    public function test_menu_without_any_profile_omits_dead_loop_items(): void
    {
        $newSpeaker = $this->speakerUser();
        $menu = $this->contextFor($newSpeaker, 'speaker')->menu();
        $labels = collect($menu)->flatMap(fn ($s) => $s['items'])->pluck('label')->all();
        $sectionLabels = collect($menu)->pluck('label')->all();

        foreach (['আমার প্রোফাইল', 'তারিখ আমদানি', 'প্রিমিয়াম ও পেমেন্ট', 'মাসের রিপোর্ট'] as $dead) {
            $this->assertNotContains($dead, $labels);
        }
        $this->assertNotContains('আর্থিক', $sectionLabels);
        foreach (['ড্যাশবোর্ড', 'চ্যাট', 'বিজ্ঞপ্তি', 'সাহায্য ও সাপোর্ট', 'ওয়েবসাইট দেখুন'] as $kept) {
            $this->assertContains($kept, $labels);
        }
    }

    public function test_menu_anchors_point_to_verified_profile_when_selected_is_unverified(): void
    {
        // Own profile unverified (selected by default), assisted
        // profile verified.
        $unverified = $this->publishedSpeaker([
            'verified' => false, 'verified_at' => null, 'status' => 'draft',
        ]);
        $verified = $this->publishedSpeaker();
        $verified->update(['assistant_user_id' => $unverified->user_id]);

        $menu = $this->contextFor($unverified->user, 'speaker')->menu();
        $hrefs = collect($menu)->flatMap(fn ($s) => $s['items'])->pluck('href')->all();

        $base = route('speaker.dashboard', ['speaker_id' => $verified->id]);
        $this->assertContains($base.'#calendar', $hrefs);
        $this->assertContains($base.'#requests', $hrefs);
    }
}

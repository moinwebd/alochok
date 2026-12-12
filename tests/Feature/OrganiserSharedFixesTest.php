<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\ChatThread;
use App\Models\Question;
use App\Models\Speaker;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Services\ChatService;
use App\Support\DashboardContext;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Regression tests for the organiser + shared dashboard fixes
 * (12 Dec 2026 investigation): throttle separation, per-side chat
 * read state, admin shell on shared pages, notification targets,
 * expired waitlist offers, payment-method gating, dual-role
 * switcher and badge counts.
 */
class OrganiserSharedFixesTest extends AlochokTestCase
{
    private function booking(Speaker $speaker, User $organiser, string $status = 'requested', array $extra = []): Booking
    {
        return Booking::create(array_merge([
            'speaker_id' => $speaker->id,
            'organiser_id' => $organiser->id,
            'date' => now()->addDays(20)->toDateString(),
            'status' => $status,
            'district' => 'ঢাকা',
        ], $extra));
    }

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

    private function contextFor(User $user, ?string $area = null): DashboardContext
    {
        $request = Request::create('/chat');
        $request->setUserResolver(fn () => $user);

        return new DashboardContext($user, $request, $area);
    }

    public function test_chat_throttle_does_not_block_questions_or_reviews(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $thread = app(ChatService::class)->threadFor($speaker, $organiser);

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($organiser)->post(route('chat.store', $thread), ['body' => "বার্তা $i"])
                ->assertRedirect();
        }
        // Chat budget exhausted...
        $this->actingAs($organiser)->post(route('chat.store', $thread), ['body' => 'আরেকটি'])
            ->assertStatus(429);
        // ...but the question budget is separate (was 429 before).
        $this->actingAs($organiser)->post(route('questions.store', $speaker->slug), [
            'question' => 'আপনি কি অনলাইনে আলোচনা করেন?',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('questions', ['asker_id' => $organiser->id]);
    }

    public function test_chat_read_state_is_per_side_and_admin_marks_nothing(): void
    {
        $speaker = $this->publishedSpeaker();
        $assistant = User::factory()->create(['role' => 'assistant']);
        $speaker->update(['assistant_user_id' => $assistant->id]);
        $organiser = $this->organiser();
        $admin = $this->admin();
        $chat = app(ChatService::class);
        $thread = $chat->threadFor($speaker, $organiser);

        // Organiser writes: speaker side unread = 1 for owner AND
        // assistant; organiser's own badge stays 0.
        $chat->send($thread, $organiser, 'আসসালামু আলাইকুম');
        $this->assertSame(1, $this->contextFor($speaker->user)->unreadChatMessages());
        $this->assertSame(1, $this->contextFor($assistant)->unreadChatMessages());
        $this->assertSame(0, $this->contextFor($organiser)->unreadChatMessages());
        // Admin has no chat badge at all.
        $this->assertSame(0, $this->contextFor($admin)->unreadChatMessages());

        // Admin viewing marks NOTHING read.
        $this->actingAs($admin)->get(route('chat.show', $thread))->assertOk();
        $this->assertSame(1, $this->contextFor($speaker->user)->unreadChatMessages());

        // Assistant reading clears the whole speaker side...
        $this->actingAs($assistant)->get(route('chat.show', $thread))->assertOk();
        $this->assertSame(0, $this->contextFor($speaker->user)->unreadChatMessages());
        $this->assertSame(0, $this->contextFor($assistant)->unreadChatMessages());

        // Speaker replies: organiser unread = 1. The assistant
        // opening the thread must NOT clear the organiser's badge.
        $chat->send($thread->fresh(), $speaker->user, 'ওয়ালাইকুম আসসালাম');
        $this->assertSame(1, $this->contextFor($organiser)->unreadChatMessages());
        $this->actingAs($assistant)->get(route('chat.show', $thread))->assertOk();
        $this->assertSame(1, $this->contextFor($organiser)->unreadChatMessages());

        // Organiser reading clears badge AND chat notifications.
        $this->assertGreaterThan(0, $organiser->unreadNotifications()->count());
        $this->actingAs($organiser)->get(route('chat.show', $thread))->assertOk();
        $this->assertSame(0, $this->contextFor($organiser)->unreadChatMessages());
        $chatNotifications = $organiser->unreadNotifications()->get()
            ->filter(fn ($n) => ($n->data['type'] ?? null) === 'chat_message');
        $this->assertCount(0, $chatNotifications);
    }

    public function test_chat_notifications_coalesce_per_thread(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $chat = app(ChatService::class);
        $thread = $chat->threadFor($speaker, $organiser);

        $chat->send($thread, $organiser, 'প্রথম বার্তা');
        $chat->send($thread, $organiser, 'দ্বিতীয় বার্তা');
        $chat->send($thread, $organiser, 'তৃতীয় বার্তা');

        $unread = $speaker->user->unreadNotifications()->get()
            ->filter(fn ($n) => ($n->data['type'] ?? null) === 'chat_message');
        $this->assertCount(1, $unread);
        $this->assertSame(3, $unread->first()->data['count']);
        $this->assertSame('তৃতীয় বার্তা', $unread->first()->data['excerpt']);
    }

    public function test_admin_keeps_admin_shell_on_booking_and_chat(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $admin = $this->admin();
        $booking = $this->booking($speaker, $organiser);
        $thread = app(ChatService::class)->threadFor($speaker, $organiser, $booking);

        foreach ([route('bookings.show', $booking), route('chat.show', $thread), route('chat.index'), route('notifications.index')] as $url) {
            $html = $this->actingAs($admin)->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('যাচাই কেন্দ্র', $html, $url);
            $this->assertStringContainsString('প্রার্থী তালিকা', $html, $url);
            $this->assertStringContainsString(route('admin.logout'), $html, $url);
        }
    }

    public function test_notification_click_marks_read_and_redirects_to_safe_target(): void
    {
        $speaker = $this->publishedSpeaker(['status' => 'draft', 'verified' => false]);
        $organiser = $this->organiser();
        $booking = $this->booking($speaker, $organiser, 'expired');

        // Hold-expired notice whose stored URL points at the now
        // unpublished profile: must land on the booking, not 404.
        $id = $this->notify($organiser, [
            'type' => 'booking_hold_expired',
            'url' => route('speakers.show', $speaker->slug),
            'booking_id' => $booking->id,
        ]);
        $this->actingAs($organiser)->get(route('notifications.open', $id))
            ->assertRedirect(route('bookings.show', $booking));
        $this->assertNotNull($organiser->notifications()->find($id)->read_at);

        // Review-approved pointing at an unpublished profile falls
        // back to the organiser dashboard.
        $id = $this->notify($organiser, [
            'type' => 'review_approved',
            'url' => route('speakers.show', $speaker->slug),
        ]);
        $this->actingAs($organiser)->get(route('notifications.open', $id))
            ->assertRedirect(route('organiser.dashboard'));

        // Reverify-due and report notices now have targets.
        $id = $this->notify($speaker->user, ['type' => 'reverify_due', 'speaker_id' => $speaker->id]);
        $this->actingAs($speaker->user)->get(route('notifications.open', $id))
            ->assertRedirect(route('speaker.dashboard'));
        $id = $this->notify($organiser, ['type' => 'report_resolved']);
        $this->actingAs($organiser)->get(route('notifications.open', $id))
            ->assertRedirect(route('home'));
    }

    public function test_mark_all_button_hidden_when_nothing_unread(): void
    {
        $organiser = $this->organiser();
        $this->actingAs($organiser)->get(route('notifications.index'))
            ->assertOk()->assertDontSee('সব পড়া হয়েছে চিহ্নিত করুন');

        $this->notify($organiser, ['type' => 'booking_confirmed']);
        $this->actingAs($organiser)->get(route('notifications.index'))
            ->assertOk()->assertSee('সব পড়া হয়েছে চিহ্নিত করুন');
    }

    public function test_expired_waitlist_offer_is_friendly_not_410(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $entry = WaitlistEntry::create([
            'speaker_id' => $speaker->id,
            'organiser_id' => $organiser->id,
            'date' => now()->addDays(10)->toDateString(),
            'status' => 'offered',
            'position' => 1,
            'offered_at' => now()->subDays(2),
            'offered_expires_at' => now()->subDay(),
        ]);

        // Dashboard: no live accept form, Bengali expiry note.
        $html = $this->actingAs($organiser)->get(route('organiser.dashboard'))
            ->assertOk()->assertSee('মেয়াদ শেষ হয়ে গেছে')->getContent();
        $this->assertStringNotContainsString(route('waitlist.accept', $entry), $html);

        // Accepting anyway: redirect + Bengali error, never raw 410.
        $this->actingAs($organiser)->post(route('waitlist.accept', $entry))
            ->assertRedirect(route('organiser.dashboard'))
            ->assertSessionHasErrors('waitlist');
    }

    public function test_payment_method_gating_and_admin_notification(): void
    {
        config(['payments.bkash_number' => null, 'payments.nagad_number' => '01700000000']);
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $admin = $this->admin();
        $booking = $this->booking($speaker, $organiser, 'confirmed');

        // Dropdown offers only the configured method.
        $html = $this->actingAs($organiser)->get(route('bookings.show', $booking))
            ->assertOk()->getContent();
        $this->assertStringContainsString('value="nagad"', $html);
        $this->assertStringNotContainsString('value="bkash"', $html);
        // Payment status label is Bengali, never raw.
        $this->assertStringNotContainsString('<strong>pending</strong>', $html);

        // Recording the unconfigured method is blocked server-side.
        $this->actingAs($organiser)->post(route('bookings.payment.store', $booking), [
            'amount_bdt' => 1000, 'payment_method' => 'bkash', 'trx_id' => 'TRX-BK-1',
        ])->assertSessionHasErrors('payment_method');
        $this->assertDatabaseCount('booking_payments', 0);

        // The configured method records and notifies the admin.
        $this->actingAs($organiser)->post(route('bookings.payment.store', $booking), [
            'amount_bdt' => 1000, 'payment_method' => 'nagad', 'trx_id' => 'TRX-NG-1',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('booking_payments', 1);
        $adminTypes = $admin->unreadNotifications()->get()->map(fn ($n) => $n->data['type'] ?? null);
        $this->assertContains('payment_recorded', $adminTypes);

        // Nothing configured at all: clear warning, no form.
        config(['payments.nagad_number' => null]);
        $this->actingAs($organiser)->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('নম্বর এখনো প্রকাশ করা হয়নি')
            ->assertDontSee('রেকর্ড জমা দিন');
    }

    public function test_approved_payment_on_cancelled_booking_flags_refund_decision(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $admin = $this->admin();
        $booking = $this->booking($speaker, $organiser, 'cancelled');
        $payment = BookingPayment::create([
            'booking_id' => $booking->id,
            'recorded_by' => $organiser->id,
            'amount_bdt' => 2000,
            'payment_method' => 'bkash',
            'trx_id' => 'TRX-REF-1',
            'status' => 'pending',
        ]);

        $payment->update(['status' => 'approved']);

        $adminTypes = $admin->unreadNotifications()->get()->map(fn ($n) => $n->data['type'] ?? null);
        $this->assertContains('payment_refund_decision', $adminTypes);
        $this->actingAs($admin)->get(route('bookings.show', $booking))
            ->assertOk()->assertSee('ফেরতের সিদ্ধান্ত অ্যাডমিন নেবেন');
    }

    public function test_canceller_is_not_notified_about_own_cancellation(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $booking = $this->booking($speaker, $organiser, 'confirmed');

        $this->actingAs($organiser)->post(route('bookings.cancel', $booking), [
            'reason' => 'অনুষ্ঠান পিছিয়ে গেছে',
        ])->assertRedirect();

        $organiserTypes = $organiser->unreadNotifications()->get()->map(fn ($n) => $n->data['type'] ?? null);
        $speakerTypes = $speaker->user->unreadNotifications()->get()->map(fn ($n) => $n->data['type'] ?? null);
        $this->assertNotContains('booking_cancelled', $organiserTypes);
        $this->assertContains('booking_cancelled', $speakerTypes);
    }

    public function test_review_submit_stores_all_fields_and_notifies_admin(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $admin = $this->admin();
        $booking = $this->booking($speaker, $organiser, 'completed', [
            'date' => now()->subDays(2)->toDateString(),
        ]);

        // Detail form carries the same fields as the dashboard form.
        $html = $this->actingAs($organiser)->get(route('bookings.show', $booking))
            ->assertOk()->getContent();
        foreach (['name="rating"', 'name="communication"', 'name="punctual"', 'name="would_recommend"', 'name="body"'] as $field) {
            $this->assertStringContainsString($field, $html);
        }

        $this->actingAs($organiser)->post(route('reviews.store', $booking), [
            'rating' => 5, 'communication' => 4, 'punctual' => 1,
            'would_recommend' => 1, 'body' => 'চমৎকার আলোচনা',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('reviews', [
            'booking_id' => $booking->id, 'communication' => 4, 'status' => 'pending',
        ]);
        $adminTypes = $admin->unreadNotifications()->get()->map(fn ($n) => $n->data['type'] ?? null);
        $this->assertContains('review_submitted', $adminTypes);

        // Own review status is explained on the detail page.
        $this->actingAs($organiser)->get(route('bookings.show', $booking))
            ->assertOk()->assertSee('অনুমোদনের পর বক্তার প্রোফাইলে প্রকাশিত হবে');

        // Rejected state is explained too.
        $booking->review->update(['status' => 'rejected']);
        $this->actingAs($organiser)->get(route('bookings.show', $booking))
            ->assertOk()->assertSee('প্রকাশ করা হয়নি');
    }

    public function test_dual_role_switcher_from_real_activity(): void
    {
        // Speaker who also organises -> organiser link in shell.
        $speaker = $this->publishedSpeaker();
        $other = $this->publishedSpeaker();
        $this->booking($other, $speaker->user);
        $this->actingAs($speaker->user)->get(route('chat.index'))
            ->assertOk()->assertSee('data-area-switcher', false)
            ->assertSee('আয়োজক ড্যাশবোর্ড');

        // Organiser who assists a speaker -> speaker link.
        $assistantOrganiser = $this->organiser();
        $assisted = $this->publishedSpeaker();
        $assisted->update(['assistant_user_id' => $assistantOrganiser->id]);
        $this->booking($other, $assistantOrganiser);
        $this->actingAs($assistantOrganiser)->get(route('organiser.dashboard'))
            ->assertOk()->assertSee('data-area-switcher', false)
            ->assertSee('বক্তা ড্যাশবোর্ড');

        // Plain organiser: no switcher.
        $plain = $this->organiser();
        $this->actingAs($plain)->get(route('organiser.dashboard'))
            ->assertOk()->assertDontSee('data-area-switcher', false);
    }

    public function test_pending_requests_badge_counts_all_managed_profiles(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);
        $one = $this->publishedSpeaker();
        $two = $this->publishedSpeaker();
        $one->update(['assistant_user_id' => $assistant->id]);
        $two->update(['assistant_user_id' => $assistant->id]);
        $organiser = $this->organiser();
        $this->booking($one, $organiser);
        $this->booking($two, $organiser);
        $this->booking($two, $organiser);

        $this->assertSame(3, $this->contextFor($assistant, 'speaker')->pendingRequests());
    }

    public function test_get_started_sidebar_anchors_are_not_dead(): void
    {
        // Speaker account with no profile yet: calendar/requests
        // items point at the dashboard, not dead anchors.
        $newSpeaker = $this->speakerUser();
        $menu = $this->contextFor($newSpeaker, 'speaker')->menu();
        $hrefs = collect($menu)->flatMap(fn ($s) => $s['items'])->pluck('href')->all();
        $this->assertNotContains(route('speaker.dashboard').'#calendar', $hrefs);
        $this->assertNotContains(route('speaker.dashboard').'#requests', $hrefs);

        // Verified profile: anchors are live.
        $speaker = $this->publishedSpeaker();
        $menu = $this->contextFor($speaker->user, 'speaker')->menu();
        $hrefs = collect($menu)->flatMap(fn ($s) => $s['items'])->pluck('href')->all();
        $this->assertContains(route('speaker.dashboard').'#calendar', $hrefs);
        $this->assertContains(route('speaker.dashboard').'#requests', $hrefs);
    }

    public function test_chat_index_shows_unread_preview_and_booking(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $booking = $this->booking($speaker, $organiser, 'confirmed');
        $chat = app(ChatService::class);
        $thread = $chat->threadFor($speaker, $organiser, $booking);
        $chat->send($thread, $speaker->user, 'অনুষ্ঠানের বিষয় জানাবেন');

        $html = $this->actingAs($organiser)->get(route('chat.index'))
            ->assertOk()
            ->assertSee('পরীক্ষা বক্তা')
            ->assertSee('1টি নতুন')
            ->getContent();
        $this->assertStringContainsString('অনুষ্ঠানের বিষয় জানাবেন', $html);
        $this->assertStringContainsString($booking->date->format('d M Y'), $html);
        // Organiser never sees their own name labelled আয়োজক.
        $this->assertStringNotContainsString('আয়োজক: '.$organiser->name, $html);
    }

    public function test_rejected_question_shows_reason_and_questions_paginate(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        Question::create([
            'speaker_id' => $speaker->id,
            'asker_id' => $organiser->id,
            'question' => 'বাতিল হওয়া প্রশ্ন',
            'answer' => 'এই উত্তর দেখানো উচিত নয়',
            'status' => 'rejected',
            'rejection_reason' => 'বিষয়টি প্রোফাইলের সঙ্গে মেলে না',
        ]);
        for ($i = 0; $i < 11; $i++) {
            Question::create([
                'speaker_id' => $speaker->id,
                'asker_id' => $organiser->id,
                'question' => "প্রশ্ন $i",
                'status' => 'pending',
            ]);
        }

        $this->actingAs($organiser)->get(route('organiser.dashboard'))
            ->assertOk()
            ->assertSee('মোট 12টি')
            ->assertSee('questions_page=2', false);

        $this->actingAs($organiser)->get(route('organiser.dashboard', ['questions_page' => 2]))
            ->assertOk()
            ->assertSee('বিষয়টি প্রোফাইলের সঙ্গে মেলে না')
            ->assertDontSee('এই উত্তর দেখানো উচিত নয়');
    }

    public function test_organiser_dashboard_empty_sections_and_hold_deadline(): void
    {
        $organiser = $this->organiser();
        $this->actingAs($organiser)->get(route('organiser.dashboard'))
            ->assertOk()
            ->assertSee('অপেক্ষমাণ তালিকা')
            ->assertSee('অপেক্ষমাণ তালিকায় কোনো তারিখ নেই')
            ->assertSee('আমার প্রশ্ন')
            ->assertSee('এখনো কোনো বক্তাকে প্রশ্ন করেননি');

        $speaker = $this->publishedSpeaker();
        $booking = $this->booking($speaker, $organiser, 'requested', [
            'hold_expires_at' => now()->addHours(50),
        ]);
        $this->actingAs($organiser)->get(route('organiser.dashboard'))
            ->assertOk()
            ->assertSee('বক্তার সাড়া দেওয়ার শেষ সময়')
            ->assertSee($booking->hold_expires_at->format('d M Y H:i'));
    }

    public function test_booking_detail_confirm_button_and_back_link_per_role(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $booking = $this->booking($speaker, $organiser, 'requested');

        // Speaker side can confirm from the detail page.
        $html = $this->actingAs($speaker->user)->get(route('bookings.show', $booking))
            ->assertOk()->assertSee('বুকিং নিশ্চিত করুন')->getContent();
        $this->assertStringContainsString(route('speaker.bookings.confirm', $booking), $html);
        $this->assertStringContainsString(route('speaker.dashboard'), $html);

        // Organiser cannot confirm; back link goes to own dashboard.
        $html = $this->actingAs($organiser)->get(route('bookings.show', $booking))
            ->assertOk()->assertDontSee('বুকিং নিশ্চিত করুন')->getContent();
        $this->assertStringContainsString(route('organiser.dashboard'), $html);

        // Admin confirms via the admin route.
        $html = $this->actingAs($this->admin())->get(route('bookings.show', $booking))
            ->assertOk()->getContent();
        $this->assertStringContainsString(route('admin.bookings.confirm', $booking), $html);
    }

    public function test_bengali_error_pages(): void
    {
        $this->get('/ei-pata-nei-xyz')->assertStatus(404)
            ->assertSee('পাতাটি পাওয়া যায়নি');

        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $stranger = $this->organiser();
        $thread = app(ChatService::class)->threadFor($speaker, $organiser);
        $this->actingAs($stranger)->get(route('chat.show', $thread))
            ->assertStatus(403)->assertSee('এই পাতায় ঢোকার অনুমতি নেই');
    }
}

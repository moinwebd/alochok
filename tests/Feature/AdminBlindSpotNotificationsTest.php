<?php

namespace Tests\Feature;

use App\Models\Speaker;
use App\Models\User;
use App\Notifications\DecisionNotification;
use App\Notifications\ReverifyDueNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Admin-blind spots (19 Dec 2026 audit): profile reports, premium
 * requests and advance payments used to wait unseen in the panel,
 * and re-verification notices were in-app only. Admins now get a
 * queued mail + in-app notice for each — without TrxIDs or report
 * details, which stay behind the admin login.
 */
class AdminBlindSpotNotificationsTest extends AlochokTestCase
{
    private function disabledAdmin(): User
    {
        return User::factory()->create([
            'is_admin' => true, 'role' => 'speaker', 'disabled_at' => now(),
        ]);
    }

    /** Mail body (intro lines) of a DecisionNotification. */
    private function mailBody(DecisionNotification $notification, User $admin): string
    {
        return implode("\n", $notification->toMail($admin)->introLines);
    }

    public function test_admins_are_notified_when_a_profile_report_is_submitted(): void
    {
        $admin = $this->admin();
        $secondAdmin = $this->admin();
        $disabledAdmin = $this->disabledAdmin();
        $speaker = $this->publishedSpeaker(['name' => 'রিপোর্ট পাওয়া বক্তা']);

        Notification::fake();
        $this->actingAs($this->organiser())
            ->post(route('reports.store', $speaker->slug), [
                'reason' => 'ভুয়া পরিচয়',
                'details' => 'আমার নম্বর 01799999999, বিস্তারিত গোপন কথা।',
            ])->assertRedirect()->assertSessionHasNoErrors();

        foreach ([$admin, $secondAdmin] as $recipient) {
            Notification::assertSentTo($recipient, DecisionNotification::class,
                function (DecisionNotification $notification, array $channels) use ($recipient) {
                    $this->assertSame('profile_report_submitted', $notification->type);
                    $this->assertContains('mail', $channels);
                    $this->assertContains('database', $channels);
                    $this->assertStringContainsString('রিপোর্ট পাওয়া বক্তা', $notification->body);
                    $this->assertStringContainsString('ভুয়া পরিচয়', $notification->body);
                    // Details (phone/personal data) never leave the panel.
                    $mail = $this->mailBody($notification, $recipient);
                    $this->assertStringNotContainsString('01799999999', $mail);
                    $this->assertStringNotContainsString('গোপন কথা', $mail);
                    $this->assertSame(route('admin.reports.index'), $notification->toMail($recipient)->actionUrl);

                    return true;
                });
        }
        Notification::assertNotSentTo($disabledAdmin, DecisionNotification::class);
        Notification::assertNotSentTo($speaker->user, DecisionNotification::class);
    }

    public function test_admins_are_notified_when_a_premium_request_is_submitted(): void
    {
        $admin = $this->admin();
        $disabledAdmin = $this->disabledAdmin();
        $speaker = $this->makePremiumEligible($this->publishedSpeaker(['name' => 'প্রিমিয়াম চাওয়া বক্তা']));
        $plan = $this->premiumPlan();

        Notification::fake();
        $this->actingAs($speaker->user)->post(route('speaker.premium.store'), [
            'premium_plan_id' => $plan->id,
            'payment_method' => 'bkash',
            'trx_id' => 'SECRET-TRX-123',
        ])->assertRedirect()->assertSessionHasNoErrors();

        Notification::assertSentTo($admin, DecisionNotification::class,
            function (DecisionNotification $notification, array $channels) use ($admin, $plan) {
                $this->assertSame('premium_request_submitted', $notification->type);
                $this->assertContains('mail', $channels);
                $this->assertStringContainsString('প্রিমিয়াম চাওয়া বক্তা', $notification->body);
                $this->assertStringContainsString($plan->name, $notification->body);
                $this->assertStringContainsString('500', $notification->body);
                $this->assertStringContainsString('বিকাশ', $notification->body);
                $mail = $this->mailBody($notification, $admin);
                $this->assertStringNotContainsString('SECRET-TRX-123', $mail);
                $this->assertSame(route('admin.premium.requests'), $notification->toMail($admin)->actionUrl);

                return true;
            });
        Notification::assertNotSentTo($disabledAdmin, DecisionNotification::class);
        Notification::assertNotSentTo($speaker->user, DecisionNotification::class);
    }

    public function test_admins_are_notified_when_an_advance_payment_is_recorded(): void
    {
        $speaker = $this->publishedSpeaker(['name' => 'অগ্রিম পাওয়া বক্তা']);
        $organiser = $this->organiser();
        $booking = $this->confirmedBooking($speaker, $organiser);
        $admin = $this->admin();
        $disabledAdmin = $this->disabledAdmin();

        Notification::fake();
        $this->actingAs($organiser)->post(route('bookings.payment.store', $booking), [
            'amount_bdt' => 10000,
            'payment_method' => 'bkash',
            'trx_id' => 'SECRET-ADV-456',
        ])->assertRedirect()->assertSessionHasNoErrors();

        Notification::assertSentTo($admin, DecisionNotification::class,
            function (DecisionNotification $notification, array $channels) use ($admin, $booking) {
                $this->assertSame('payment_recorded', $notification->type);
                $this->assertContains('mail', $channels);
                $this->assertStringContainsString('অগ্রিম পাওয়া বক্তা', $notification->body);
                $this->assertStringContainsString($booking->date->format('d M Y'), $notification->body);
                $this->assertStringContainsString('10,000', $notification->body);
                $this->assertStringContainsString('বিকাশ', $notification->body);
                $mail = $this->mailBody($notification, $admin);
                $this->assertStringNotContainsString('SECRET-ADV-456', $mail);
                $this->assertSame(route('admin.payments.index'), $notification->toMail($admin)->actionUrl);

                return true;
            });
        Notification::assertNotSentTo($disabledAdmin, DecisionNotification::class);

        // The speaker side still gets its own notice.
        Notification::assertSentTo($speaker->user, DecisionNotification::class,
            fn (DecisionNotification $notification) => $notification->type === 'advance_payment_recorded');
    }

    public function test_admin_who_is_the_speaker_is_not_notified_twice_for_a_payment(): void
    {
        $speaker = $this->publishedSpeaker();
        $speaker->user->forceFill(['is_admin' => true])->save();
        $organiser = $this->organiser();
        $booking = $this->confirmedBooking($speaker, $organiser);
        $otherAdmin = $this->admin();

        Notification::fake();
        $this->actingAs($organiser)->post(route('bookings.payment.store', $booking), [
            'amount_bdt' => 5000,
            'payment_method' => 'nagad',
            'trx_id' => 'ADV-DOUBLE-1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        // Speaker-admin: only the speaker-side notice, not a second
        // admin one. The other admin gets the admin notice.
        $speakerAdminNotices = Notification::sent($speaker->user, DecisionNotification::class);
        $this->assertCount(1, $speakerAdminNotices);
        $this->assertSame('advance_payment_recorded', $speakerAdminNotices->first()->type);

        $otherAdminNotices = Notification::sent($otherAdmin, DecisionNotification::class);
        $this->assertCount(1, $otherAdminNotices);
        $this->assertSame('payment_recorded', $otherAdminNotices->first()->type);
    }

    public function test_reverify_due_notification_includes_mail_channel(): void
    {
        $admin = $this->admin();
        $speaker = $this->publishedSpeaker([
            'name' => 'পুনর্যাচাই বক্তা',
            'reverify_due_at' => now()->subDay(),
        ]);

        $notification = new ReverifyDueNotification($speaker);
        $this->assertContains('database', $notification->via($admin));
        $this->assertContains('mail', $notification->via($admin));

        $mail = $notification->toMail($admin);
        $body = implode("\n", $mail->introLines);
        $this->assertStringContainsString('পুনর্যাচাই বক্তা', $body);
        $this->assertStringContainsString($speaker->reverify_due_at->format('d M Y'), $body);
        $this->assertSame(route('speakers.show', $speaker->slug), $mail->actionUrl);

        // No slug yet — fall back to the home page, never a broken link.
        $slugless = new Speaker(['name' => 'স্লাগহীন বক্তা', 'slug' => null]);
        $slugless->forceFill(['reverify_due_at' => now()]);
        $this->assertSame(url('/'), (new ReverifyDueNotification($slugless))->toMail($admin)->actionUrl);

        // The command reaches admins and the speaker user alike.
        Notification::fake();
        $this->artisan('speakers:reverify-check')->assertExitCode(0);
        Notification::assertSentTo($admin, ReverifyDueNotification::class);
        Notification::assertSentTo($speaker->user, ReverifyDueNotification::class);
    }
}

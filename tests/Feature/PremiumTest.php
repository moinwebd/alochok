<?php

namespace Tests\Feature;

use App\Models\PremiumRequest;

class PremiumTest extends AlochokTestCase
{
    public function test_unverified_speaker_cannot_request_premium(): void
    {
        $speaker = $this->publishedSpeaker(['verified' => false]);
        $plan = $this->premiumPlan();

        $this->actingAs($speaker->user)->post(route('speaker.premium.store'), [
            'premium_plan_id' => $plan->id,
            'payment_method' => 'bkash',
            'trx_id' => 'TRX123',
        ])->assertRedirect()->assertSessionHasErrors('premium');
        $this->assertSame(0, PremiumRequest::count());
    }

    public function test_request_then_admin_approval_activates_premium(): void
    {
        $speaker = $this->makePremiumEligible($this->publishedSpeaker());
        $plan = $this->premiumPlan();
        $admin = $this->admin();

        // Request with manual bKash TrxID.
        $this->actingAs($speaker->user)->post(route('speaker.premium.store'), [
            'premium_plan_id' => $plan->id,
            'payment_method' => 'bkash',
            'trx_id' => 'BKASH9X7',
        ])->assertRedirect();
        $request = PremiumRequest::first();
        $this->assertSame('pending', $request->status);
        $this->assertSame(500, $request->price_bdt);
        $this->assertFalse($speaker->fresh()->isPremium());

        // Request alone is not premium: no badge yet. (The page may
        // mention "প্রিমিয়াম" in the Q&A/report links only via the
        // premium section — so check the badge markup specifically.)
        $this->get(route('speakers.show', $speaker->slug))
            ->assertOk()
            ->assertDontSee('rounded-full bg-gold', false);

        // Admin approves after verifying the TrxID by hand.
        $this->actingAs($admin)->post(route('admin.premium.approve', $request))
            ->assertRedirect();
        $request = $request->fresh();
        $this->assertSame('approved', $request->status);
        $this->assertNotNull($request->starts_at);
        $this->assertTrue($request->expires_at->isFuture());
        $this->assertTrue($speaker->fresh()->isPremium());
        $this->get(route('speakers.show', $speaker->slug))->assertSee('প্রিমিয়াম');
    }

    public function test_admin_reject_keeps_speaker_free(): void
    {
        $speaker = $this->makePremiumEligible($this->publishedSpeaker());
        $plan = $this->premiumPlan();
        $this->actingAs($speaker->user)->post(route('speaker.premium.store'), [
            'premium_plan_id' => $plan->id,
            'payment_method' => 'nagad',
            'trx_id' => 'NAGAD1',
        ]);
        $request = PremiumRequest::first();

        $this->actingAs($this->admin())->post(route('admin.premium.reject', $request), [
            'admin_notes' => 'TrxID মেলেনি।',
        ])->assertRedirect();

        $this->assertSame('rejected', $request->fresh()->status);
        $this->assertFalse($speaker->fresh()->isPremium());
    }

    public function test_premium_speakers_list_first(): void
    {
        $free = $this->publishedSpeaker(['name' => 'আ-ফ্রি বক্তা']);
        $premium = $this->publishedSpeaker(['name' => 'জ-প্রিমিয়াম বক্তা']);
        $plan = $this->premiumPlan();
        $request = PremiumRequest::create([
            'speaker_id' => $premium->id,
            'premium_plan_id' => $plan->id,
            'user_id' => $premium->user_id,
            'status' => 'approved',
            'payment_method' => 'bkash',
            'trx_id' => 'T1',
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDays(29),
        ]);
        $this->assertTrue($premium->fresh()->isPremium());

        $this->get(route('speakers.index'))
            ->assertOk()
            ->assertSeeInOrder(['জ-প্রিমিয়াম বক্তা', 'আ-ফ্রি বক্তা']);
    }

    public function test_whatsapp_button_only_for_premium_with_opt_in(): void
    {
        $plan = $this->premiumPlan();

        // Free speaker with a number + opt-in: number stays hidden.
        $free = $this->publishedSpeaker([
            'whatsapp_number' => '01700000000', 'whatsapp_opt_in' => true,
        ]);
        // (The share button links to wa.me/?text= with no number.)
        $this->get(route('speakers.show', $free->slug))->assertDontSee('wa.me/880');

        // Premium speaker, no opt-in: still hidden.
        $premium = $this->publishedSpeaker([
            'whatsapp_number' => '01700000001', 'whatsapp_opt_in' => false,
        ]);
        PremiumRequest::create([
            'speaker_id' => $premium->id, 'premium_plan_id' => $plan->id,
            'user_id' => $premium->user_id, 'status' => 'approved',
            'payment_method' => 'bkash', 'trx_id' => 'T2',
            'starts_at' => now()->subDay(), 'expires_at' => now()->addDays(29),
        ]);
        $this->get(route('speakers.show', $premium->slug))->assertDontSee('wa.me/880');

        // Premium + opt-in: button shows.
        $premium->update(['whatsapp_opt_in' => true]);
        $this->get(route('speakers.show', $premium->slug))
            ->assertSee('wa.me/8801700000001', false);
    }

    public function test_monthly_report_page_loads_for_speaker(): void
    {
        $speaker = $this->publishedSpeaker();
        $this->confirmedBooking($speaker);

        $this->actingAs($speaker->user)->get(route('speaker.premium.report'))
            ->assertOk()
            ->assertSee('মাসের ভিজিট ও বুকিং রিপোর্ট');
    }

    public function test_draft_price_is_labelled_draft(): void
    {
        $plan = $this->premiumPlan();
        $this->assertStringContainsString('খসড়া মূল্য', $plan->priceLabel());

        $speaker = $this->publishedSpeaker();
        $this->actingAs($speaker->user)->get(route('speaker.premium.index'))
            ->assertOk()
            ->assertSee('খসড়া মূল্য');
    }
}

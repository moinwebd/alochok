<?php

namespace Tests\Feature;

use App\Models\BookingPayment;

class BookingPaymentTest extends AlochokTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Only methods with a configured payee number can be
        // recorded (12 Dec fix) — configure both for these tests.
        config([
            'payments.bkash_number' => '01700000001',
            'payments.nagad_number' => '01700000002',
        ]);
    }

    public function test_organiser_records_payment_then_admin_approves_with_draft_commission(): void
    {
        $speaker = $this->publishedSpeaker();
        $organiser = $this->organiser();
        $booking = $this->confirmedBooking($speaker, $organiser);
        $booking->update(['commission_percent' => 5.00]);
        $admin = $this->admin();

        // Organiser records a manual bKash advance payment.
        $this->actingAs($organiser)->post(route('bookings.payment.store', $booking), [
            'amount_bdt' => 10000,
            'payment_method' => 'bkash',
            'trx_id' => 'ADV123',
        ])->assertRedirect();

        $payment = BookingPayment::first();
        $this->assertSame('pending', $payment->status);
        $this->assertSame(10000, $payment->amount_bdt);
        // Draft commission snapshot from the booking (5% of 10,000).
        $this->assertSame(500, $payment->commission_amount_bdt);

        // Admin approves after verifying the TrxID by hand.
        $this->actingAs($admin)->post(route('admin.payments.approve', $payment), [
            'commission_percent' => 10,
        ])->assertRedirect();
        $payment = $payment->fresh();
        $this->assertSame('approved', $payment->status);
        $this->assertSame('10.00', (string) $payment->commission_percent);
        $this->assertSame(1000, $payment->commission_amount_bdt);
    }

    public function test_payment_can_be_rejected_and_approved_one_refunded(): void
    {
        $speaker = $this->publishedSpeaker();
        $booking = $this->confirmedBooking($speaker);
        $admin = $this->admin();

        $this->actingAs($booking->organiser)->post(route('bookings.payment.store', $booking), [
            'amount_bdt' => 5000, 'payment_method' => 'nagad', 'trx_id' => 'R1',
        ]);
        $pending = BookingPayment::first();
        $this->actingAs($admin)->post(route('admin.payments.reject', $pending), [
            'admin_notes' => 'TrxID ভুল।',
        ]);
        $this->assertSame('rejected', $pending->fresh()->status);

        // Refund needs an approved payment first.
        $this->actingAs($booking->organiser)->post(route('bookings.payment.store', $booking), [
            'amount_bdt' => 5000, 'payment_method' => 'nagad', 'trx_id' => 'R2',
        ]);
        $second = BookingPayment::where('trx_id', 'R2')->first();
        $this->actingAs($admin)->post(route('admin.payments.refund', $second))
            ->assertRedirect()->assertSessionHasErrors('payment');
        $this->actingAs($admin)->post(route('admin.payments.approve', $second));
        $this->actingAs($admin)->post(route('admin.payments.refund', $second), [
            'admin_notes' => 'বুকিং বাতিল হয়েছে।',
        ])->assertRedirect();
        $this->assertSame('refunded', $second->fresh()->status);
    }

    public function test_booking_page_shows_refund_and_cancel_rules(): void
    {
        $speaker = $this->publishedSpeaker();
        $booking = $this->confirmedBooking($speaker);

        $this->actingAs($booking->organiser)->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('অগ্রিম ও ফেরতের নিয়ম')
            ->assertSee('কমিশন (খসড়া ৫–১০%)');
    }

    public function test_stranger_cannot_record_payment_on_others_booking(): void
    {
        $speaker = $this->publishedSpeaker();
        $booking = $this->confirmedBooking($speaker);

        $this->actingAs($this->organiser())->post(route('bookings.payment.store', $booking), [
            'amount_bdt' => 1000, 'payment_method' => 'bkash', 'trx_id' => 'X1',
        ])->assertForbidden();
        $this->assertSame(0, BookingPayment::count());
    }
}

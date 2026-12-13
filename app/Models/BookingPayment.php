<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An advance-payment RECORD for a booking. Scaffolding only — no
 * live gateway, no real money moves through this site. The organiser
 * (or admin) records a manual bKash/Nagad payment with its TrxID;
 * the admin verifies it by hand and approves, rejects, or marks it
 * refunded. Commission is a DRAFT figure, recorded for the record
 * only — nothing is charged automatically.
 */
class BookingPayment extends Model
{
    public const STATUSES = ['pending', 'approved', 'rejected', 'refunded'];

    public const PAYMENT_METHODS = [
        'bkash' => 'বিকাশ',
        'nagad' => 'নগদ',
    ];

    protected $fillable = [
        'booking_id', 'recorded_by', 'amount_bdt', 'payment_method',
        'trx_id', 'status', 'commission_percent', 'commission_amount_bdt',
        'admin_notes', 'reviewed_by', 'reviewed_at',
        'refund_trx_id', 'refund_amount_bdt', 'refund_method', 'refunded_at',
    ];

    protected $casts = [
        'amount_bdt' => 'integer',
        'commission_percent' => 'decimal:2',
        'commission_amount_bdt' => 'integer',
        'reviewed_at' => 'datetime',
        'refund_amount_bdt' => 'integer',
        'refunded_at' => 'datetime',
    ];

    /** TrxIDs are stored in one canonical form (H2). */
    public function setTrxIdAttribute(?string $value): void
    {
        $this->attributes['trx_id'] = \App\Support\TrxId::normalize($value);
    }

    public function setRefundTrxIdAttribute(?string $value): void
    {
        $this->attributes['refund_trx_id'] = \App\Support\TrxId::normalize($value);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function paymentMethodLabel(): ?string
    {
        return $this->payment_method ? (self::PAYMENT_METHODS[$this->payment_method] ?? $this->payment_method) : null;
    }

    /** Draft commission amount for a percent, in taka. */
    public function commissionFor(float $percent): int
    {
        return (int) round($this->amount_bdt * $percent / 100);
    }
}

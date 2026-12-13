<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A premium profile request. Manual-payment flow (same pattern as
 * MadrasaKhoj): the speaker requests a plan and pays by bKash/Nagad;
 * the admin verifies the transaction ID by hand and approves.
 * Premium never implies verified — only verified speakers can go
 * premium, and approval never changes verification status.
 */
class PremiumRequest extends Model
{
    public const STATUSES = ['pending', 'approved', 'rejected', 'expired'];

    public const PAYMENT_METHODS = [
        'bkash' => 'বিকাশ',
        'nagad' => 'নগদ',
    ];

    protected $fillable = [
        'speaker_id', 'premium_plan_id', 'user_id', 'status',
        'payment_method', 'trx_id', 'price_bdt', 'duration_days', 'starts_at', 'expires_at',
        'admin_notes', 'reviewed_by', 'reviewed_at',
        'expiry_reminder_7d_sent_at', 'expiry_reminder_1d_sent_at',
    ];

    protected $casts = [
        'price_bdt' => 'integer',
        'duration_days' => 'integer',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'expiry_reminder_7d_sent_at' => 'datetime',
        'expiry_reminder_1d_sent_at' => 'datetime',
    ];

    /** TrxIDs are stored in one canonical form (H2). */
    public function setTrxIdAttribute(?string $value): void
    {
        $this->attributes['trx_id'] = \App\Support\TrxId::normalize($value);
    }

    public function speaker(): BelongsTo
    {
        return $this->belongsTo(Speaker::class)->withTrashed();
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PremiumPlan::class, 'premium_plan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Currently active: approved AND not yet expired. Expiry is
     * time-based, so an expired premium falls back to a normal
     * listing automatically — no cron needed for the display.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'approved')
            ->where('expires_at', '>', now());
    }

    public function isActive(): bool
    {
        return $this->status === 'approved'
            && $this->expires_at !== null
            && $this->expires_at->isFuture();
    }

    public function paymentMethodLabel(): ?string
    {
        return $this->payment_method ? (self::PAYMENT_METHODS[$this->payment_method] ?? $this->payment_method) : null;
    }
}

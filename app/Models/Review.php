<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = [
        'speaker_id', 'booking_id', 'organiser_id', 'rating',
        'punctual', 'communication', 'would_recommend', 'body', 'status', 'rejection_reason',
    ];

    protected $casts = [
        'punctual' => 'boolean',
        'would_recommend' => 'boolean',
    ];

    public function speaker(): BelongsTo
    {
        return $this->belongsTo(Speaker::class)->withTrashed();
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function organiser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organiser_id');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }
}

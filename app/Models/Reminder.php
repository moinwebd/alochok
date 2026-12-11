<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reminder extends Model
{
    public const TYPES = ['confirmed', '30d', '7d', '1d', 'morning'];

    protected $fillable = ['booking_id', 'type', 'remind_at', 'sent_at'];

    protected $casts = [
        'remind_at' => 'datetime',
        'sent_at' => 'datetime',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function scopeDue($query)
    {
        return $query->whereNull('sent_at')->where('remind_at', '<=', now());
    }
}

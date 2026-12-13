<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaitlistEntry extends Model
{
    protected $fillable = [
        'speaker_id', 'organiser_id', 'date', 'status', 'position',
        'offered_at', 'offered_expires_at', 'booking_id',
    ];

    protected $casts = [
        'date' => 'date',
        'offered_at' => 'datetime',
        'offered_expires_at' => 'datetime',
    ];

    public function speaker(): BelongsTo
    {
        return $this->belongsTo(Speaker::class)->withTrashed();
    }

    public function organiser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organiser_id');
    }

    public function scopeWaiting($query)
    {
        return $query->where('status', 'waiting')->orderBy('position');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    protected $fillable = [
        'speaker_id', 'organiser_id', 'date', 'status', 'event_type',
        'district', 'venue', 'details', 'contact_phone', 'contact_email',
        'hold_expires_at', 'confirmed_at', 'cancelled_reason',
        'cancelled_by', 'meeting_link', 'created_by_admin',
    ];

    protected $casts = [
        'date' => 'date',
        'hold_expires_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'created_by_admin' => 'boolean',
    ];

    // Contact details are private to the two parties + admin.
    protected $hidden = ['contact_phone', 'contact_email'];

    public function speaker(): BelongsTo
    {
        return $this->belongsTo(Speaker::class);
    }

    public function organiser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organiser_id');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function chatThread(): HasOne
    {
        return $this->hasOne(ChatThread::class);
    }

    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }

    public function canBeReviewedBy(User $user): bool
    {
        return $this->status === 'completed'
            && $this->organiser_id === $user->id
            && $this->review === null;
    }
}

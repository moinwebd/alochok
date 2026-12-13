<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatThread extends Model
{
    protected $fillable = ['speaker_id', 'organiser_id', 'booking_id', 'subject', 'last_message_at'];

    protected $casts = ['last_message_at' => 'datetime'];

    public function speaker(): BelongsTo
    {
        return $this->belongsTo(Speaker::class)->withTrashed();
    }

    public function organiser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organiser_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'thread_id')->orderBy('created_at');
    }

    public function canAccess(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->isAdmin()) {
            return true;
        }
        if ($this->organiser_id === $user->id) {
            return true;
        }
        return $user->managesSpeaker($this->speaker);
    }
}

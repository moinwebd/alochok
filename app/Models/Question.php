<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A visitor's question to a speaker. Published only when the
 * speaker has answered AND consented to publication. Answers can
 * then be turned into blog content by the admin.
 */
class Question extends Model
{
    public const STATUSES = ['pending', 'answered', 'published', 'rejected'];

    protected $fillable = [
        'speaker_id', 'asker_id', 'question', 'answer', 'answered_by',
        'status', 'speaker_consent', 'answered_at', 'published_at',
        'rejection_reason',
    ];

    protected $casts = [
        'speaker_consent' => 'boolean',
        'answered_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    public function speaker(): BelongsTo
    {
        return $this->belongsTo(Speaker::class)->withTrashed();
    }

    public function asker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asker_id');
    }

    public function answeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'answered_by');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    /** Publishable only with a real answer and the speaker's consent. */
    public function canBePublished(): bool
    {
        return $this->answer !== null
            && trim($this->answer) !== ''
            && $this->speaker_consent
            && in_array($this->status, ['answered', 'published'], true);
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }
}

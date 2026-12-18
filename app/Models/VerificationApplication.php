<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationApplication extends Model
{
    protected $fillable = [
        'speaker_id', 'user_id', 'status', 'nid_document_path',
        'certificate_document_path', 'step_identity', 'step_video_call',
        'step_institution', 'step_social', 'video_call_notes',
        'institution_notes', 'references', 'rejection_reason',
        'duplicate_warning', 'reviewed_by', 'reviewed_at', 'is_reverification',
        'consent_given_at', 'documents_deleted_at',
    ];

    protected $casts = [
        'references' => 'array',
        'step_identity' => 'boolean',
        'step_video_call' => 'boolean',
        'step_institution' => 'boolean',
        'step_social' => 'boolean',
        'duplicate_warning' => 'boolean',
        'is_reverification' => 'boolean',
        'reviewed_at' => 'datetime',
        'consent_given_at' => 'datetime',
        'documents_deleted_at' => 'datetime',
    ];

    // Document paths are NEVER serialized: they are admin-only.
    protected $hidden = ['nid_document_path', 'certificate_document_path'];

    public function speaker(): BelongsTo
    {
        return $this->belongsTo(Speaker::class)->withTrashed();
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

    public function allStepsDone(): bool
    {
        return $this->step_identity && $this->step_video_call
            && $this->step_institution && $this->step_social;
    }

    public function verifiedWhat(): array
    {
        $what = [];
        if ($this->step_identity) {
            $what[] = 'identity';
        }
        if ($this->step_institution) {
            $what[] = 'degree';
            $what[] = 'institution';
        }
        if ($this->step_social) {
            $what[] = 'social';
        }
        return $what;
    }
}

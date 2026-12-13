<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Admin-only pipeline record for an APPROVED candidate speaker.
 *
 * A prospect is a candidate, never a verified speaker: it has no
 * public page, no verified badge, and no public search entry. It
 * becomes a real speaker only through convertToSpeaker(), which
 * creates a DRAFT, unverified Speaker that must still pass the
 * normal 4-step verification before it can ever be published.
 */
class Prospect extends Model
{
    public const STATUSES = [
        'not_contacted' => 'যোগাযোগ হয়নি',
        'contacted' => 'যোগাযোগ করা হয়েছে',
        'verification_in_progress' => 'যাচাই চলছে',
        'verified' => 'যাচাই সম্পন্ন',
        'rejected' => 'বাতিল',
    ];

    /** Statuses an admin may set directly. 'verified' needs a linked speaker that is actually verified. */
    public const SETTABLE_STATUSES = [
        'not_contacted', 'contacted', 'verification_in_progress', 'rejected',
    ];

    public const CONTACT_ROUTE_STATUSES = [
        'found' => 'রাস্তা আছে',
        'partial' => 'আংশিক রাস্তা',
        'not_found' => 'রাস্তা পাওয়া যায়নি',
    ];

    /** The 6 verification checklist steps from the onboarding pack. */
    public const CHECKLIST_STEPS = [
        'identity' => 'পরিচয় + এনআইডি/সার্টিফিকেট',
        'degree' => 'ডিগ্রি + প্রতিষ্ঠান',
        'official_link' => 'অফিসিয়াল লিংক',
        'fee' => 'ফি (অনলাইন/সরাসরি)',
        'schedule' => '২ বছরের শিডিউল',
        'contact_person' => 'যোগাযোগের ব্যক্তি/সহকারী',
    ];

    /**
     * Bengali topic strings from the approved list, mapped to the
     * Islamic topic keys used by Speaker. Anything unmapped is
     * dropped on conversion (and noted) — never guessed.
     */
    public const TOPIC_KEY_MAP = [
        'তাফসির' => 'tafsir',
        'হাদিস' => 'hadith',
        'আকিদা' => 'aqidah',
        'সিরাত' => 'seerat',
        'ফিকহ' => 'fiqh',
        'কুরআন তিলাওয়াত' => 'quran',
        'পারিবারিক' => 'family',
        'পারিবারিক জীবন' => 'family',
        'যুবক' => 'youth',
        'যুবকদের বিষয়' => 'youth',
        'যুবকদের লেকচার' => 'youth',
        'যুবকদের দাওয়াহ' => 'youth',
        'যুবসমাজ' => 'youth',
    ];

    protected $fillable = [
        'name', 'slug', 'base_location', 'district_id',
        'category', 'topics', 'facebook_url', 'youtube_url',
        'website_url', 'email', 'contact_route',
        'contact_route_status', 'contact_route_note', 'status',
        'rejection_reason', 'verification_checklist', 'notes',
        'speaker_id',
    ];

    protected $casts = [
        'topics' => 'array',
        'verification_checklist' => 'array',
    ];

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function speaker(): BelongsTo
    {
        return $this->belongsTo(Speaker::class)->withTrashed();
    }

    public function contactLogs(): HasMany
    {
        return $this->hasMany(ProspectContactLog::class)->latest('contacted_at');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function contactRouteLabel(): string
    {
        return self::CONTACT_ROUTE_STATUSES[$this->contact_route_status] ?? $this->contact_route_status;
    }

    /** Checklist with every step present, defaulting to pending. */
    public function checklist(): array
    {
        $stored = $this->verification_checklist ?? [];
        $out = [];
        foreach (self::CHECKLIST_STEPS as $key => $label) {
            $out[$key] = $stored[$key] ?? 'pending';
        }
        return $out;
    }

    public function checklistDoneCount(): int
    {
        return count(array_filter($this->checklist(), fn ($v) => $v === 'done'));
    }

    /**
     * Topic keys the conversion can carry over to a Speaker.
     * Returns [keys, unmapped strings] so nothing is silently lost.
     */
    public function topicKeys(): array
    {
        $keys = [];
        $unmapped = [];
        foreach ($this->topics ?? [] as $topic) {
            if (isset(self::TOPIC_KEY_MAP[$topic])) {
                $keys[] = self::TOPIC_KEY_MAP[$topic];
            } else {
                $unmapped[] = $topic;
            }
        }
        return [array_values(array_unique($keys)), $unmapped];
    }

    public function scopeByStatus($query, ?string $status)
    {
        if ($status && isset(self::STATUSES[$status])) {
            return $query->where('status', $status);
        }
        return $query;
    }

    protected static function booted(): void
    {
        static::creating(function (Prospect $prospect) {
            if (! $prospect->slug) {
                $prospect->slug = \Illuminate\Support\Str::slug($prospect->name) ?: 'prospect-'.\Illuminate\Support\Str::random(6);
            }
            if ($prospect->verification_checklist === null) {
                $prospect->verification_checklist = array_fill_keys(
                    array_keys(self::CHECKLIST_STEPS), 'pending'
                );
            }
        });
    }
}

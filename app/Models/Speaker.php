<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Speaker extends Model
{
    // Admin delete is soft: profile hidden everywhere public,
    // history preserved, admin can restore (13 Dec 2026).
    use SoftDeletes;

    public const TOPICS = [
        'tafsir' => 'তাফসির',
        'hadith' => 'হাদিস',
        'aqidah' => 'আকিদা',
        'seerat' => 'সিরাত',
        'family' => 'পারিবারিক',
        'youth' => 'যুবসমাজ',
        'fiqh' => 'ফিকহ',
        'quran' => 'কুরআন তিলাওয়াত',
    ];


    /**
     * Speaker categories (roadmap step 6, early). Islamic speakers
     * are the launch category; the other three are the plan's next
     * categories, added now so the directory can grow without a
     * schema change. No speakers exist in them yet.
     */
    public const CATEGORIES = [
        'islamic' => 'ইসলামিক বক্তা',
        'general' => 'সাধারণ পরামর্শক',
        'career' => 'ক্যারিয়ার উপদেষ্টা',
        'business' => 'ব্যবসায়িক উপদেষ্টা',
    ];


    /** Topic list per category. Islamic topics stay exactly as TOPICS. */
    public const TOPICS_BY_CATEGORY = [
        'islamic' => self::TOPICS,
        'general' => [
            'family' => 'পারিবারিক',
            'youth' => 'যুবসমাজ',
            'education' => 'শিক্ষা-নির্দেশনা',
            'health' => 'স্বাস্থ্য-সচেতনতা',
            'social' => 'সামাজিক বিষয়',
            'personal' => 'ব্যক্তিগত উন্নয়ন',
        ],
        'career' => [
            'planning' => 'ক্যারিয়ার পরিকল্পনা',
            'jobs' => 'চাকরি ও সিভি',
            'abroad' => 'বিদেশে উচ্চশিক্ষা',
            'freelancing' => 'ফ্রিল্যান্সিং',
            'skills' => 'দক্ষতা উন্নয়ন',
            'exams' => 'পরীক্ষার প্রস্তুতি',
        ],
        'business' => [
            'planning' => 'ব্যবসা পরিকল্পনা',
            'startup' => 'স্টার্টআপ',
            'marketing' => 'মার্কেটিং',
            'finance' => 'অর্থ ও হিসাব',
            'ecommerce' => 'ই-কমার্স',
            'agriculture' => 'কৃষি ব্যবসা',
        ],
    ];


    public static function topicsForCategory(string $category): array
    {
        $map = self::TOPICS_BY_CATEGORY;
        return $map[$category] ?? $map['islamic'];
    }

    public const FEE_TYPES = [
        'free' => 'ফ্রি',
        'fixed' => 'নির্ধারিত ফি',
        'negotiable' => 'আলোচনাসাপেক্ষ',
    ];

    /** Roman tokens mapped to Bengali, for Banglish name search. */
    public const BANGLISH_MAP = [
        'mufti' => 'মুফতি', 'maulana' => 'মাওলানা', 'moulana' => 'মাওলানা',
        'hafiz' => 'হাফেজ', 'hafez' => 'হাফেজ', 'qari' => 'কারী',
        'sheikh' => 'শায়খ', 'shaikh' => 'শায়খ',
        'mohammad' => 'মোহাম্মদ', 'muhammad' => 'মুহাম্মদ', 'mohammed' => 'মোহাম্মদ',
        'abdul' => 'আবদুল', 'abdur' => 'আবদুর', 'ahmad' => 'আহমদ', 'ahmed' => 'আহমেদ',
        'islam' => 'ইসলাম', 'uddin' => 'উদ্দিন', 'rahman' => 'রহমান', 'karim' => 'করিম',
        'hossain' => 'হোসাইন', 'hossen' => 'হোসেন', 'ali' => 'আলী',
        'khan' => 'খান', 'chowdhury' => 'চৌধুরী', 'siddique' => 'সিদ্দিক',
    ];

    protected $fillable = [
        'user_id', 'assistant_user_id', 'name', 'slug',
        'photo_path', 'designation', 'institution',
        'division_id', 'district_id', 'topics', 'bio',
        'education', 'experience_years', 'demo_video_url',
        'demo_video_url_2', 'demo_audio_url', 'facebook_url', 'youtube_url',
        'fee_type', 'fee_online', 'fee_inperson', 'online_available',
        // verified / status are deliberately NOT mass-assignable
        // (audit LOW): verification and publication state change
        // only through explicit forceFill() in admin/service code.
        'allow_multiple_per_day', 'max_bookings_per_day', 'verified_at',
        'verified_what', 'reverify_due_at', 'category', 'is_sample',
        'views_count', 'whatsapp_number', 'whatsapp_opt_in',
        'demo_video_url_3', 'demo_video_url_4', 'gallery_images',
    ];

    protected $casts = [
        'topics' => 'array',
        'education' => 'array',
        'verified_what' => 'array',
        'online_available' => 'boolean',
        'allow_multiple_per_day' => 'boolean',
        'max_bookings_per_day' => 'integer',
        'verified' => 'boolean',
        'verified_at' => 'datetime',
        'reverify_due_at' => 'datetime',
        'is_sample' => 'boolean',
        'whatsapp_opt_in' => 'boolean',
        'gallery_images' => 'array',
        'needs_re_review' => 'boolean',
        're_review_requested_at' => 'datetime',
        're_review_fields' => 'array',
    ];

    /**
     * Identity fields the verified badge vouches for. Editing any
     * of these after verification flags the profile for admin
     * re-review (audit H4); the badge stays up meanwhile.
     * Key => Bengali label shown to the admin.
     */
    public const RE_REVIEW_FIELDS = [
        'designation' => 'পদবি',
        'institution' => 'প্রতিষ্ঠান',
        'education' => 'শিক্ষাগত যোগ্যতা',
        'topics' => 'বিষয়',
        'bio' => 'সংক্ষিপ্ত জীবনী',
        'demo_video_url' => 'ডেমো ভিডিও লিংক',
        'demo_video_url_2' => 'দ্বিতীয় ডেমো ভিডিও লিংক',
        'demo_video_url_3' => 'বাড়তি ডেমো ভিডিও লিংক ১',
        'demo_video_url_4' => 'বাড়তি ডেমো ভিডিও লিংক ২',
        'demo_audio_url' => 'ডেমো অডিও লিংক',
        'facebook_url' => 'ফেসবুক পেজের লিংক',
        'youtube_url' => 'ইউটিউব চ্যানেলের লিংক',
        'photo_path' => 'প্রোফাইল ছবি',
        'gallery_images' => 'গ্যালারি ছবি',
    ];

    /** Bengali labels of the fields awaiting re-review. */
    public function reReviewFieldLabels(): array
    {
        return array_values(array_filter(array_map(
            fn ($key) => self::RE_REVIEW_FIELDS[$key] ?? null,
            $this->re_review_fields ?? []
        )));
    }

    /** Flag changed identity fields for admin re-review (merges). */
    public function flagForReReview(array $fields): void
    {
        $fields = array_values(array_intersect($fields, array_keys(self::RE_REVIEW_FIELDS)));
        if ($fields === []) {
            return;
        }
        $this->forceFill([
            'needs_re_review' => true,
            're_review_requested_at' => now(),
            're_review_fields' => array_values(array_unique(array_merge(
                $this->re_review_fields ?? [], $fields
            ))),
        ])->save();
    }

    public function clearReReview(): void
    {
        $this->forceFill([
            'needs_re_review' => false,
            're_review_requested_at' => null,
            're_review_fields' => null,
        ])->save();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assistant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assistant_user_id');
    }

    public function prospect(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Prospect::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(VerificationApplication::class);
    }

    public function verificationHistories(): HasMany
    {
        return $this->hasMany(VerificationHistory::class);
    }

    public function slots(): HasMany
    {
        return $this->hasMany(ScheduleSlot::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function waitlist(): HasMany
    {
        return $this->hasMany(WaitlistEntry::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    public function publishedQuestions(): HasMany
    {
        return $this->questions()->published();
    }

    public function premiumRequests(): HasMany
    {
        return $this->hasMany(PremiumRequest::class);
    }

    /** The currently active premium request, if any. */
    public function activePremiumRequest(): ?PremiumRequest
    {
        return $this->premiumRequests()->active()->latest()->first();
    }

    public function isPremium(): bool
    {
        // Directory queries eager-load this count to avoid one query
        // per card; other callers fall back to the relation query.
        if (array_key_exists('active_premium_requests_count', $this->attributes)) {
            return (int) $this->attributes['active_premium_requests_count'] > 0;
        }

        return $this->activePremiumRequest() !== null;
    }

    /** WhatsApp button: only for premium speakers who opted in. */
    public function showsWhatsapp(): bool
    {
        return $this->isPremium()
            && $this->whatsapp_opt_in
            && ! empty($this->whatsapp_number);
    }

    /** Extra demo/gallery slots exist only on premium profiles. */
    public function extraDemoUrls(): array
    {
        if (! $this->isPremium()) {
            return [];
        }
        return array_values(array_filter([
            $this->demo_video_url_3, $this->demo_video_url_4,
        ]));
    }

    public function galleryImageUrls(): array
    {
        if (! $this->isPremium()) {
            return [];
        }
        return $this->gallery_images ?? [];
    }

    public function approvedReviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('status', 'approved');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function scopeVerified($query)
    {
        return $query->where('verified', true);
    }

    /**
     * Search by name — Bengali and Banglish. The Banglish
     * tokens are translated to Bengali and searched as well, so
     * "mufti abdul" finds "মুফতি আবদুল".
     */
    public function scopeSearch($query, ?string $term)
    {
        if (! $term) {
            return $query;
        }

        $term = trim($term);
        $tokens = preg_split('/\s+/', mb_strtolower($term));
        $bengali = [];
        foreach ($tokens as $token) {
            $bengali[] = self::BANGLISH_MAP[$token] ?? null;
        }
        $bengali = array_values(array_filter($bengali));

        // Escape LIKE wildcards in user input: "%" or "_" typed by a
        // visitor must search literally, not match everyone.
        $escape = fn (string $v) => addcslashes($v, '%_\\');
        return $query->where(function ($q) use ($term, $bengali, $escape) {
            $q->whereRaw("name like ? escape '\\'", ['%'.$escape($term).'%']);
            $slugTerm = Str::slug($term);
            if ($slugTerm !== '') {
                $q->orWhereRaw("slug like ? escape '\\'", ['%'.$escape($slugTerm).'%']);
            }
            foreach ($bengali as $word) {
                $q->orWhereRaw("name like ? escape '\\'", ['%'.$escape($word).'%']);
            }
        });
    }

    public function displayName(): string
    {
        return $this->name;
    }

    public function topicLabels(): array
    {
        $map = self::topicsForCategory($this->category ?? 'islamic');
        return array_values(array_filter(array_map(
            fn ($key) => $map[$key] ?? null,
            $this->topics ?? []
        )));
    }

    public function categoryLabel(): string
    {
        $map = self::CATEGORIES;
        return $map[$this->category ?? 'islamic'] ?? $this->category;
    }

    public function feeLabel(): string
    {
        return match ($this->fee_type) {
            'free' => 'ফ্রি',
            'fixed' => 'নির্ধারিত ফি',
            default => 'আলোচনাসাপেক্ষ',
        };
    }

    /**
     * M5: how many CONFIRMED (plus pending-hold) bookings one day
     * may carry. Single-event speakers: 1. Multi-per-day speakers:
     * their own cap (default 3 when enabled without a cap).
     */
    public function effectiveDailyCap(): int
    {
        if (! $this->allow_multiple_per_day) {
            return 1;
        }
        $cap = (int) ($this->max_bookings_per_day ?? 0);

        return $cap >= 2 ? min($cap, 10) : 3;
    }

    /** Live (requested hold + confirmed) bookings on a date. */
    public function liveBookingsOn(Carbon $date): int
    {
        return $this->bookings()
            ->whereDate('date', $date->toDateString())
            ->whereIn('status', ['requested', 'confirmed'])
            ->count();
    }

    /**
     * Status of a date: free | partial | pending | booked | blocked
     * (past = past). "partial" = a multi-per-day speaker already has
     * a live booking that day but capacity remains (M5) — shown
     * honestly on the public calendar instead of plain "booked".
     */
    public function statusOn(Carbon $date): string
    {
        if ($date->copy()->startOfDay()->lessThan(today())) {
            return 'past';
        }
        $slot = $this->slots()->whereDate('date', $date->toDateString())->first();
        if ($slot && $slot->status === 'blocked') {
            return 'blocked';
        }
        if ($slot && $slot->status === 'booked' && ! $slot->booking_id) {
            return 'booked'; // imported booked day: unavailable
        }
        $live = $this->liveBookingsOn($date);
        if ($live === 0) {
            return ($slot && $slot->status === 'pending') ? 'pending' : 'free';
        }
        if ($live < $this->effectiveDailyCap()) {
            return 'partial';
        }
        $confirmed = $this->bookings()->whereDate('date', $date->toDateString())
            ->where('status', 'confirmed')->exists();

        return $confirmed ? 'booked' : 'pending';
    }

    public function isFreeOn(Carbon $date): bool
    {
        if ($date->copy()->startOfDay()->lessThan(today())) {
            return false;
        }
        $slot = $this->slots()->whereDate('date', $date->toDateString())->first();
        if ($slot && ($slot->status === 'blocked'
            || ($slot->status === 'booked' && ! $slot->booking_id))) {
            return false;
        }

        return $this->liveBookingsOn($date) < $this->effectiveDailyCap();
    }

    /**
     * 24-month availability map: date string => status. The calendar
     * never extends beyond 24 months from today.
     */
    public function availabilityMap(?Carbon $from = null, int $months = 24): array
    {
        $from = ($from ?? today())->startOfDay();
        $to = $from->copy()->addMonths($months)->endOfMonth();
        $slots = $this->slots()
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->get()->keyBy(fn ($slot) => $slot->date->toDateString());
        $liveCounts = $this->bookings()
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->whereIn('status', ['requested', 'confirmed'])
            ->get()->groupBy(fn ($b) => $b->date->toDateString())
            ->map(fn ($rows) => $rows->count());
        $cap = $this->effectiveDailyCap();

        $map = [];
        $day = $from->copy();
        while ($day->lte($to)) {
            $key = $day->toDateString();
            $slot = $slots->get($key);
            $live = (int) ($liveCounts[$key] ?? 0);
            if ($slot && $slot->status === 'blocked') {
                $map[$key] = 'blocked';
            } elseif ($slot && $slot->status === 'booked' && ! $slot->booking_id) {
                $map[$key] = 'booked';
            } elseif ($live > 0 && $live < $cap) {
                $map[$key] = 'partial';
            } elseif ($slot) {
                $map[$key] = $slot->status;
            } else {
                $map[$key] = 'free';
            }
            $day->addDay();
        }

        return $map;
    }

    public function averageRating(): ?float
    {
        if (array_key_exists('approved_reviews_avg_rating', $this->attributes)) {
            $avg = $this->attributes['approved_reviews_avg_rating'];
        } else {
            $avg = $this->approvedReviews()->avg('rating');
        }

        return $avg === null ? null : round((float) $avg, 1);
    }

    /**
     * Profile completion from the actual profile fields — the
     * dashboard widget shows this percentage and the missing list,
     * never an invented number. Verification counts as one item;
     * its status is also shown separately in the widget.
     *
     * @return array{percent: int, done: int, total: int, missing: array<int, string>}
     */
    public function profileCompletion(): array
    {
        $education = collect($this->education ?? [])
            ->contains(fn ($row) => filled($row['degree'] ?? null) || filled($row['institution'] ?? null));

        $checks = [
            'প্রোফাইল ছবি' => filled($this->photo_path),
            'পদবি' => filled($this->designation),
            'প্রতিষ্ঠান' => filled($this->institution),
            'জেলা' => filled($this->district_id),
            'বিষয়' => ! empty($this->topics),
            'সংক্ষিপ্ত জীবনী' => filled($this->bio),
            'শিক্ষাগত যোগ্যতা' => $education,
            'অভিজ্ঞতা' => $this->experience_years !== null,
            'ডেমো ভিডিও' => filled($this->demo_video_url),
            'অফিসিয়াল পেজের লিংক' => filled($this->facebook_url) || filled($this->youtube_url),
            'ফি-এর ধরন' => filled($this->fee_type),
            'পরিচয় যাচাই' => (bool) $this->verified,
        ];

        $done = collect($checks)->filter()->count();
        $total = count($checks);

        return [
            'percent' => (int) round($done / $total * 100),
            'done' => $done,
            'total' => $total,
            'missing' => array_keys(array_filter($checks, fn ($ok) => ! $ok)),
        ];
    }

    /**
     * PUBLIC-SAFE representation. Deliberately excludes everything
     * private: there is no phone, NID, certificate, email or address
     * on a Speaker at all, and this method is the only shape the
     * public API/views should use.
     */
    public function publicArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'photo_path' => $this->photo_path,
            'designation' => $this->designation,
            'institution' => $this->institution,
            'district' => $this->district?->label(),
            'division' => $this->division?->label(),
            'topics' => $this->topicLabels(),
            'bio' => $this->bio,
            'education' => $this->education,
            'experience_years' => $this->experience_years,
            'demo_video_url' => $this->demo_video_url,
            'demo_audio_url' => $this->demo_audio_url,
            'facebook_url' => $this->facebook_url,
            'youtube_url' => $this->youtube_url,
            'fee_type' => $this->fee_type,
            'fee_online' => $this->fee_online,
            'fee_inperson' => $this->fee_inperson,
            'online_available' => $this->online_available,
            'verified' => $this->verified,
            'verified_at' => $this->verified_at?->toDateString(),
            'verified_what' => $this->verified_what,
            'is_sample' => $this->is_sample,
            'average_rating' => $this->averageRating(),
            'reviews_count' => $this->approvedReviews()->count(),
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Speaker $speaker) {
            // Always uniquify, including against soft-deleted rows
            // (M8): slug, slug-2, slug-3 ... never a 500.
            $speaker->slug = \App\Support\Slugger::unique(
                self::class, $speaker->slug ?: $speaker->name, 'bokta');
        });
    }
}

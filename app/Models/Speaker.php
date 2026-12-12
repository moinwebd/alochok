<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Speaker extends Model
{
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

    public const TOPICS_EN = [
        'tafsir' => 'Tafsir',
        'hadith' => 'Hadith',
        'aqidah' => 'Aqidah',
        'seerat' => 'Seerat',
        'family' => 'Family',
        'youth' => 'Youth',
        'fiqh' => 'Fiqh',
        'quran' => 'Quran recitation',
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

    public const CATEGORIES_EN = [
        'islamic' => 'Islamic speaker',
        'general' => 'General advisor',
        'career' => 'Career advisor',
        'business' => 'Business advisor',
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

    public const TOPICS_BY_CATEGORY_EN = [
        'islamic' => self::TOPICS_EN,
        'general' => [
            'family' => 'Family',
            'youth' => 'Youth',
            'education' => 'Education guidance',
            'health' => 'Health awareness',
            'social' => 'Social issues',
            'personal' => 'Personal development',
        ],
        'career' => [
            'planning' => 'Career planning',
            'jobs' => 'Jobs & CV',
            'abroad' => 'Study abroad',
            'freelancing' => 'Freelancing',
            'skills' => 'Skill development',
            'exams' => 'Exam preparation',
        ],
        'business' => [
            'planning' => 'Business planning',
            'startup' => 'Startup',
            'marketing' => 'Marketing',
            'finance' => 'Finance & accounting',
            'ecommerce' => 'E-commerce',
            'agriculture' => 'Agri-business',
        ],
    ];

    public static function topicsForCategory(string $category): array
    {
        $map = app()->getLocale() === 'en'
            ? self::TOPICS_BY_CATEGORY_EN
            : self::TOPICS_BY_CATEGORY;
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
        'user_id', 'assistant_user_id', 'name', 'name_en', 'slug',
        'photo_path', 'designation', 'designation_en', 'institution',
        'division_id', 'district_id', 'topics', 'bio', 'bio_en',
        'education', 'experience_years', 'demo_video_url',
        'demo_video_url_2', 'demo_audio_url', 'facebook_url', 'youtube_url',
        'fee_type', 'fee_online', 'fee_inperson', 'online_available',
        'allow_multiple_per_day', 'verified', 'verified_at',
        'verified_what', 'reverify_due_at', 'status', 'category', 'is_sample',
        'views_count', 'whatsapp_number', 'whatsapp_opt_in',
        'demo_video_url_3', 'demo_video_url_4', 'gallery_images',
    ];

    protected $casts = [
        'topics' => 'array',
        'education' => 'array',
        'verified_what' => 'array',
        'online_available' => 'boolean',
        'allow_multiple_per_day' => 'boolean',
        'verified' => 'boolean',
        'verified_at' => 'datetime',
        'reverify_due_at' => 'datetime',
        'is_sample' => 'boolean',
        'whatsapp_opt_in' => 'boolean',
        'gallery_images' => 'array',
    ];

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
     * Search by name — Bengali, English, and Banglish. The Banglish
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

        return $query->where(function ($q) use ($term, $bengali) {
            $q->where('name', 'like', '%'.$term.'%')
                ->orWhere('name_en', 'like', '%'.$term.'%')
                ->orWhere('slug', 'like', '%'.Str::slug($term).'%');
            foreach ($bengali as $word) {
                $q->orWhere('name', 'like', '%'.$word.'%');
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
        $map = app()->getLocale() === 'en' ? self::CATEGORIES_EN : self::CATEGORIES;
        return $map[$this->category ?? 'islamic'] ?? $this->category;
    }

    public function feeLabel(): string
    {
        return match ($this->fee_type) {
            'free' => app()->getLocale() === 'en' ? 'Free' : 'ফ্রি',
            'fixed' => app()->getLocale() === 'en' ? 'Fixed fee' : 'নির্ধারিত ফি',
            default => app()->getLocale() === 'en' ? 'Negotiable' : 'আলোচনাসাপেক্ষ',
        };
    }

    /** Status of a date: free | pending | booked | blocked (past = past). */
    public function statusOn(Carbon $date): string
    {
        if ($date->isPast()) {
            return 'past';
        }
        $slot = $this->slots()->whereDate('date', $date->toDateString())->first();
        return $slot ? $slot->status : 'free';
    }

    public function isFreeOn(Carbon $date): bool
    {
        if ($date->isPast()) {
            return false;
        }
        $slot = $this->slots()->whereDate('date', $date->toDateString())->first();
        if (! $slot) {
            return true;
        }
        if ($slot->status === 'free') {
            return true;
        }
        // Pending hold: free again only if the speaker allows several
        // events on one day.
        return $slot->status === 'pending' && $this->allow_multiple_per_day;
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

        $map = [];
        $day = $from->copy();
        while ($day->lte($to)) {
            $key = $day->toDateString();
            $map[$key] = $slots->has($key) ? $slots->get($key)->status : 'free';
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
            'name_en' => $this->name_en,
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
            if (! $speaker->slug) {
                $speaker->slug = Str::slug($speaker->name_en ?: $speaker->name) ?: 'bokta-'.Str::random(6);
            }
        });
    }
}

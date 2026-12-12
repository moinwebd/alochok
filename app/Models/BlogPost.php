<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class BlogPost extends Model
{
    protected $fillable = [
        'category_id', 'author_id', 'title', 'title_en', 'slug',
        'excerpt', 'excerpt_en', 'body', 'body_en',
        'featured_image_path', 'status', 'published_at', 'is_sample',
        'question_id', 'meta_title', 'meta_description', 'views_count',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'is_sample' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published'
            && $this->published_at !== null
            && $this->published_at->isPast();
    }

    public function displayTitle(): string
    {
        return app()->getLocale() === 'en' && $this->title_en ? $this->title_en : $this->title;
    }

    public function displayExcerpt(): ?string
    {
        return app()->getLocale() === 'en' && $this->excerpt_en ? $this->excerpt_en : $this->excerpt;
    }

    public function displayBody(): string
    {
        return app()->getLocale() === 'en' && $this->body_en ? $this->body_en : $this->body;
    }

    /**
     * Honest reading time from the actual body length
     * (~180 Bengali words a minute), never below one minute.
     */
    public function readingMinutes(): int
    {
        $words = preg_split('/\s+/u', trim(strip_tags($this->displayBody())), -1, PREG_SPLIT_NO_EMPTY);

        return max(1, (int) ceil(count($words ?: []) / 180));
    }

    public function readingTimeLabel(): string
    {
        $minutes = strtr((string) $this->readingMinutes(), [
            '0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪',
            '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯',
        ]);

        return $minutes.' মিনিটে পড়ুন';
    }

    /**
     * Body split into renderable blocks for the article page.
     * Paragraphs are separated by blank lines in the stored text;
     * a short standalone line that does not end like a sentence is
     * treated as a real heading (with an anchor id), everything
     * else stays a paragraph. Nothing is invented — the table of
     * contents is built only from these detected headings.
     *
     * @return array<int, array{type: string, text: string, id: ?string}>
     */
    public function bodyBlocks(): array
    {
        $paragraphs = preg_split('/\R{2,}/u', trim($this->displayBody())) ?: [];
        $blocks = [];
        $headingIndex = 0;

        foreach ($paragraphs as $paragraph) {
            $text = trim($paragraph);
            if ($text === '') {
                continue;
            }

            $isHeading = mb_strlen($text) <= 70
                && ! str_contains($text, "\n")
                && ! preg_match('/[।.!?:;]$/u', $text)
                && ! preg_match('/^[০-৯0-9]+[.।)]/u', $text);

            if ($isHeading) {
                $headingIndex++;
                $blocks[] = ['type' => 'heading', 'text' => $text, 'id' => 'section-'.$headingIndex];
            } else {
                $blocks[] = ['type' => 'paragraph', 'text' => $text, 'id' => null];
            }
        }

        return $blocks;
    }

    public function metaTitle(): string
    {
        return $this->meta_title ?: $this->title;
    }

    public function metaDescription(): string
    {
        return $this->meta_description
            ?: ($this->excerpt ?? mb_substr(strip_tags($this->body), 0, 150));
    }

    protected static function booted(): void
    {
        static::creating(function (BlogPost $post) {
            if (! $post->slug) {
                $post->slug = Str::slug($post->title_en ?: $post->title) ?: 'lekha-'.Str::random(6);
            }
        });
    }
}

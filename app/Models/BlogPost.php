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

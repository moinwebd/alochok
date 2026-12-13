<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Support\HtmlSanitizer;
use Illuminate\Support\Str;

class BlogPost extends Model
{
    protected $fillable = [
        'category_id', 'author_id', 'title', 'slug',
        'excerpt', 'body',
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

    /** Derived Q&A copy: unpublish when consent/moderation lapses (M7). */
    public function unpublishDerivedCopy(): void
    {
        if ($this->status === 'published') {
            $this->update(['status' => 'draft', 'published_at' => null]);
        }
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
        return $this->title;
    }

    public function displayExcerpt(): ?string
    {
        return $this->excerpt;
    }

    public function displayBody(): string
    {
        return $this->body ?? '';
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

    /** Editor-written bodies are HTML; older posts are plain text. */
    public function isHtmlBody(): bool
    {
        return HtmlSanitizer::looksLikeHtml($this->body ?? '');
    }

    /**
     * Safe HTML for the public article page. Editor HTML is
     * sanitized again here (defence in depth) and headings get
     * anchor ids for the table of contents; legacy plain-text
     * bodies render through the original block heuristic.
     */
    public function renderedBody(): string
    {
        if ($this->isHtmlBody()) {
            $html = HtmlSanitizer::clean($this->body);
            $index = 0;

            return preg_replace_callback(
                '/<(h2|h3)>/i',
                function ($match) use (&$index) {
                    $index++;

                    return '<'.strtolower($match[1]).' id="section-'.$index.'">';
                },
                $html
            ) ?? $html;
        }

        $out = '';
        foreach ($this->bodyBlocks() as $block) {
            $text = e($block['text']);
            $out .= $block['type'] === 'heading'
                ? '<h2 id="'.$block['id'].'">'.$text.'</h2>'
                : '<p>'.nl2br($text).'</p>';
        }

        return $out;
    }

    /** @return array<int, array{type: string, text: string, id: string}> */
    public function headings(): array
    {
        if ($this->isHtmlBody()) {
            $headings = [];
            if (preg_match_all('/<h[23][^>]*>(.*?)<\/h[23]>/is', HtmlSanitizer::clean($this->body), $matches)) {
                foreach ($matches[1] as $i => $inner) {
                    $text = trim(html_entity_decode(strip_tags($inner), ENT_QUOTES, 'UTF-8'));
                    if ($text !== '') {
                        $headings[] = ['type' => 'heading', 'text' => $text, 'id' => 'section-'.($i + 1)];
                    }
                }
            }

            return $headings;
        }

        return array_values(array_filter(
            $this->bodyBlocks(),
            fn ($block) => $block['type'] === 'heading'
        ));
    }

    /**
     * HTML to seed the admin editor: editor bodies as stored
     * (sanitized), legacy plain text converted block by block so
     * nothing is lost when an old post is opened for editing.
     */
    public function editorBody(): string
    {
        if ($this->isHtmlBody()) {
            return HtmlSanitizer::clean($this->body);
        }

        $out = '';
        foreach ($this->bodyBlocks() as $block) {
            $text = e($block['text']);
            $out .= $block['type'] === 'heading'
                ? '<h2>'.$text.'</h2>'
                : '<p>'.nl2br($text).'</p>';
        }

        return $out;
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
            $post->slug = \App\Support\Slugger::unique(
                self::class, $post->slug ?: $post->title, 'lekha');
        });
    }
}

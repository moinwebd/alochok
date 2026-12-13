<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class BlogCategory extends Model
{
    protected $fillable = ['name', 'slug'];

    public function posts(): HasMany
    {
        return $this->hasMany(BlogPost::class, 'category_id');
    }

    public function publishedPosts(): HasMany
    {
        return $this->posts()->published();
    }

    public function label(): string
    {
        return $this->name;
    }

    protected static function booted(): void
    {
        static::creating(function (BlogCategory $category) {
            // Always uniquify (M8): a duplicate slug must become
            // slug-2, never a DB unique-index 500.
            $category->slug = \App\Support\Slugger::unique(
                self::class, $category->slug ?: $category->name, 'category');
        });
    }
}

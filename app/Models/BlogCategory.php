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
            if (! $category->slug) {
                $category->slug = Str::slug($category->name) ?: 'category-'.Str::random(6);
            }
        });
    }
}

<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Unique slug generation (M8): append -2, -3, ... until free.
 * For soft-deleting models the check includes trashed rows, because
 * the DB unique index does — a soft-deleted speaker's slug must
 * never be handed to a new profile (that was a 500 on convert).
 */
class Slugger
{
    /**
     * @param  class-string<Model>  $modelClass
     */
    public static function unique(string $modelClass, ?string $desired, string $fallbackPrefix, ?int $ignoreId = null): string
    {
        $base = $desired ? Str::slug($desired) : '';
        if ($base === '') {
            $base = $fallbackPrefix.'-'.Str::lower(Str::random(6));
        }
        $slug = $base;
        $i = 2;
        while (self::taken($modelClass, $slug, $ignoreId)) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    private static function taken(string $modelClass, string $slug, ?int $ignoreId): bool
    {
        $query = $modelClass::query();
        if (in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($modelClass), true)) {
            $query->withTrashed();
        }

        return $query->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }
}

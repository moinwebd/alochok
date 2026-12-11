<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class District extends Model
{
    protected $fillable = ['division_id', 'name', 'name_en', 'slug'];

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function label(): string
    {
        return app()->getLocale() === 'en' ? $this->name_en : $this->name;
    }
}

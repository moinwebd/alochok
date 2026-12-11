<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Division extends Model
{
    protected $fillable = ['name', 'name_en', 'slug'];

    public function districts(): HasMany
    {
        return $this->hasMany(District::class);
    }

    public function label(): string
    {
        return app()->getLocale() === 'en' ? $this->name_en : $this->name;
    }
}

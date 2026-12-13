<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Division extends Model
{
    protected $fillable = ['name', 'slug'];

    public function districts(): HasMany
    {
        return $this->hasMany(District::class);
    }

    public function label(): string
    {
        return $this->name;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A premium profile plan. Prices are DRAFT (৳500–1,000/month in the
 * plan) — Moin sets the real prices before live. Every surface that
 * shows a price must say "খসড়া মূল্য" until is_draft is false.
 */
class PremiumPlan extends Model
{
    protected $fillable = [
        'name', 'name_en', 'price_bdt', 'duration_days',
        'benefits', 'is_active', 'is_draft',
    ];

    protected $casts = [
        'price_bdt' => 'integer',
        'duration_days' => 'integer',
        'benefits' => 'array',
        'is_active' => 'boolean',
        'is_draft' => 'boolean',
    ];

    public function requests(): HasMany
    {
        return $this->hasMany(PremiumRequest::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function label(): string
    {
        return app()->getLocale() === 'en' && $this->name_en ? $this->name_en : $this->name;
    }

    /** "৳৫০০ / মাস (খসড়া মূল্য)" — draft is always labelled. */
    public function priceLabel(): string
    {
        $amount = '৳'.number_format($this->price_bdt);
        $per = $this->duration_days === 30 ? ' / মাস' : ' / '.$this->duration_days.' দিন';
        $draft = $this->is_draft ? ' (খসড়া মূল্য)' : '';
        return $amount.$per.$draft;
    }

    public function benefitLabels(): array
    {
        return $this->benefits ?? [
            'ডিরেক্টরির উপরে “প্রিমিয়াম বক্তা” সেকশনে নিশ্চিত জায়গা (প্রোফাইল সম্পূর্ণ থাকলে)',
            'বাড়তি ভিডিও ও গ্যালারি',
            'মাসের ভিজিট ও বুকিং রিপোর্ট',
            'প্রোফাইলে বিজ্ঞাপন নয়',
        ];
    }
}

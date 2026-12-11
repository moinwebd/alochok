<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProspectContactLog extends Model
{
    public const CHANNELS = [
        'facebook' => 'ফেসবুক',
        'youtube' => 'ইউটিউব',
        'website' => 'ওয়েবসাইট',
        'email' => 'ইমেইল',
        'phone' => 'ফোন',
        'in_person' => 'সরাসরি দেখা',
        'institution' => 'প্রতিষ্ঠান/মাদ্রাসা হয়ে',
        'other' => 'অন্য মাধ্যম',
    ];

    public const OUTCOMES = [
        'replied' => 'সাড়া দিয়েছেন',
        'no_reply' => 'সাড়া নেই',
        'interested' => 'আগ্রহী',
        'not_interested' => 'আগ্রহী নন',
        'scheduled' => 'কথা বলার সময় ঠিক হয়েছে',
        'other' => 'অন্য',
    ];

    protected $fillable = [
        'prospect_id', 'admin_id', 'contacted_at', 'channel',
        'outcome', 'note',
    ];

    protected $casts = [
        'contacted_at' => 'datetime',
    ];

    public function prospect(): BelongsTo
    {
        return $this->belongsTo(Prospect::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    /** Contact-form topics: stored key => Bengali label shown to visitors and admin. */
    public const SUBJECTS = [
        'fraud' => 'ভুয়া প্রোফাইল / প্রতারণার অভিযোগ',
        'verification' => 'যাচাই সংক্রান্ত',
        'booking' => 'বুকিং সংক্রান্ত',
        'technical' => 'প্রযুক্তিগত সমস্যা',
        'other' => 'অন্যান্য',
    ];

    protected $fillable = ['name', 'email', 'subject', 'message', 'email_sent', 'read_at', 'reply_body', 'replied_at', 'replied_by'];

    protected $casts = [
        'email_sent' => 'boolean',
        'read_at' => 'datetime',
        'replied_at' => 'datetime',
    ];

    public function subjectLabel(): ?string
    {
        return self::SUBJECTS[$this->subject] ?? null;
    }
}

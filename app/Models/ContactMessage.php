<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    protected $fillable = ['name', 'email', 'message', 'email_sent', 'read_at', 'reply_body', 'replied_at', 'replied_by'];

    protected $casts = [
        'email_sent' => 'boolean',
        'read_at' => 'datetime',
        'replied_at' => 'datetime',
    ];
}

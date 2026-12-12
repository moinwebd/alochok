<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'is_admin', 'phone',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }

    public function isSpeaker(): bool
    {
        return $this->role === 'speaker';
    }

    public function isAssistant(): bool
    {
        return $this->role === 'assistant';
    }

    public function isOrganiser(): bool
    {
        return $this->role === 'organiser';
    }

    /** The speaker profile this user owns (speaker accounts only). */
    public function speaker(): HasOne
    {
        return $this->hasOne(Speaker::class, 'user_id');
    }

    /** Speaker profiles this user assists (assistant accounts). */
    public function assistedSpeakers(): HasMany
    {
        return $this->hasMany(Speaker::class, 'assistant_user_id');
    }

    public function bookingsAsOrganiser(): HasMany
    {
        return $this->hasMany(Booking::class, 'organiser_id');
    }

    /**
     * Can this user manage this speaker as the speaker side (owner or
     * assistant)? Admins deliberately do NOT count: admin powers live
     * in the admin area / explicit isAdmin() allowances, so an admin
     * can never confirm bookings, set meeting links, answer or
     * consent to questions through the speaker's own routes.
     */
    public function managesSpeaker(Speaker $speaker): bool
    {
        return $speaker->user_id === $this->id
            || $speaker->assistant_user_id === $this->id;
    }
}

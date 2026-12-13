<?php

namespace App\Models;

use App\Notifications\QueuedResetPassword;
use App\Notifications\QueuedVerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Email is the identity link for owner/assistant assignment and
 * booking contact, so accounts must verify it before the sensitive
 * actions (application submit, booking request, admin linking by
 * email). Browsing and login stay open to unverified accounts.
 */
class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    // is_admin is deliberately NOT mass-assignable (audit LOW):
    // seeders/admin code set it with forceFill() explicitly.
    protected $fillable = [
        // is_admin / disabled_at deliberately NOT mass-assignable (audit LOW).
        'name', 'email', 'password', 'role', 'phone',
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
            'disabled_at' => 'datetime',
        ];
    }

    /** Queued so slow SMTP never blocks the request (audit H9a). */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new QueuedVerifyEmail);
    }

    /** Queued so slow SMTP never blocks the request (audit H9a). */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new QueuedResetPassword($token));
    }

    public function isDisabled(): bool
    {
        return $this->disabled_at !== null;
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

    /** The speaker themselves (not their assistant). */
    public function ownsSpeaker(Speaker $speaker): bool
    {
        return $speaker->user_id === $this->id;
    }

    /** Assistant of this profile, and not also its owner. */
    public function assistsSpeaker(Speaker $speaker): bool
    {
        return $speaker->assistant_user_id === $this->id
            && $speaker->user_id !== $this->id;
    }
}

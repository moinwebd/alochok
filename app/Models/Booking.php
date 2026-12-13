<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    protected $fillable = [
        'speaker_id', 'organiser_id', 'date', 'status', 'event_type',
        'district', 'venue', 'details', 'contact_phone', 'contact_email',
        'hold_expires_at', 'confirmed_at', 'cancelled_reason',
        'cancelled_by', 'meeting_link', 'created_by_admin',
        'commission_percent',
    ];

    protected $casts = [
        'date' => 'date',
        'hold_expires_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'created_by_admin' => 'boolean',
        'commission_percent' => 'decimal:2',
    ];

    // Contact details are private to the two parties + admin.
    protected $hidden = ['contact_phone', 'contact_email'];

    public function speaker(): BelongsTo
    {
        return $this->belongsTo(Speaker::class)->withTrashed();
    }

    public function organiser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organiser_id');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function chatThread(): HasOne
    {
        return $this->hasOne(ChatThread::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BookingPayment::class);
    }

    /** Only the two parties (and admin) may see the meeting link. */
    public function canSeeMeetingLink(User $user): bool
    {
        return $this->status === 'confirmed'
            && $this->meeting_link !== null
            && ($this->organiser_id === $user->id
                || $user->managesSpeaker($this->speaker)
                || $user->isAdmin());
    }

    /**
     * Refund / cancellation rules, shown on the booking page before
     * any money moves. These are the plan's written rules — no live
     * payment exists yet, so every payment is a manual record.
     */
    public static function paymentRules(): array
    {
        return [
            'অগ্রিম দিলে তা শুধু ম্যানুয়াল রেকর্ড — বিকাশ/নগদে পাঠানো টাকার TrxID অ্যাডমিন হাতে যাচাই করেন।',
            'বুকিং বাতিল হলে অগ্রিম ফেরতের সিদ্ধান্ত অ্যাডমিন নেন; ফেরত দেওয়া হলে তা এখানে "ফেরত দেওয়া হয়েছে" হিসেবে দেখাবে।',
            'কমিশন (খসড়া ৫–১০%) এখনো চূড়ান্ত হয়নি — কোনো টাকা স্বয়ংক্রিয়ভাবে কাটা হয় না।',
            'টাকা পাঠানোর আগে বক্তার যাচাইকৃত প্রোফাইল ও বুকিংয়ের তারিখ মিলিয়ে নিন।',
        ];
    }

    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }

    public function canBeReviewedBy(User $user): bool
    {
        return $this->status === 'completed'
            && $this->organiser_id === $user->id
            && $this->review === null;
    }
}

<?php

namespace App\Support;

/**
 * The payee-number gate, shared by booking advance payments and
 * premium purchases (H5): money may only be recorded for a method
 * whose receiving number is actually configured/published. No
 * number is ever invented here — config comes from the environment.
 */
class PaymentGate
{
    public static function configured(?string $method): bool
    {
        return match ($method) {
            'bkash' => (bool) config('payments.bkash_number'),
            'nagad' => (bool) config('payments.nagad_number'),
            default => false,
        };
    }

    public static function blockedMessage(): string
    {
        return 'এই মাধ্যমে টাকা নেওয়ার নম্বর এখনো প্রকাশ করা হয়নি — এই মাধ্যমের পেমেন্ট রেকর্ড করা যাবে না। টাকা পাঠানোর আগে অ্যাডমিনের সঙ্গে যোগাযোগ করে নম্বর নিশ্চিত করুন।';
    }
}

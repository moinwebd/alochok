<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Advance-payment records may only name a method whose payee
 * number is actually configured (BKASH_NUMBER / NAGAD_NUMBER).
 * Recording a payment "to" a number nobody published would
 * legitimise a payment sent to a wrong/random number.
 */
class EnsureConfiguredPaymentMethod
{
    public function handle(Request $request, Closure $next): Response
    {
        $configured = match ($request->input('payment_method')) {
            'bkash' => (bool) config('payments.bkash_number'),
            'nagad' => (bool) config('payments.nagad_number'),
            default => false,
        };

        if (! $configured) {
            return back()->withInput()->withErrors([
                'payment_method' => 'এই মাধ্যমে টাকা নেওয়ার নম্বর এখনো প্রকাশ করা হয়নি — এই মাধ্যমের পেমেন্ট রেকর্ড করা যাবে না। টাকা পাঠানোর আগে অ্যাডমিনের সঙ্গে যোগাযোগ করে নম্বর নিশ্চিত করুন।',
            ]);
        }

        return $next($request);
    }
}

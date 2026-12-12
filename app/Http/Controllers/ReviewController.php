<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Booking $booking)
    {
        $user = $request->user();
        // Only the organiser of a COMPLETED booking, once, and the
        // review stays pending until an admin approves it.
        abort_unless($user && $booking->canBeReviewedBy($user), 403);

        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'punctual' => 'nullable|boolean',
            'communication' => 'nullable|integer|min:1|max:5',
            'would_recommend' => 'nullable|boolean',
            'body' => 'nullable|string|max:1000',
        ]);

        $review = $booking->review()->create([
            'speaker_id' => $booking->speaker_id,
            'organiser_id' => $user->id,
            'rating' => $data['rating'],
            'punctual' => $data['punctual'] ?? null,
            'communication' => $data['communication'] ?? null,
            'would_recommend' => $data['would_recommend'] ?? null,
            'body' => $data['body'] ?? null,
            'status' => 'pending',
        ]);

        // Admin queue visibility: a pending review notifies admins
        // instead of waiting for someone to visit the review page.
        foreach (\App\Models\User::where('is_admin', true)->get() as $admin) {
            \App\Support\SafeNotify::send($admin, new \App\Notifications\DecisionNotification(
                'review_submitted',
                'নতুন রিভিউ অনুমোদনের অপেক্ষায়',
                $booking->speaker->name.' — '.$data['rating'].'/৫ রেটিংয়ের রিভিউ জমা হয়েছে। যাচাই করে অনুমোদন করুন।',
                route('admin.reviews.index'),
                ['booking_id' => $booking->id, 'review_id' => $review->id],
            ));
        }

        return back()->with('status', 'আপনার রিভিউ জমা হয়েছে — অনুমোদনের পর প্রকাশিত হবে।');
    }
}

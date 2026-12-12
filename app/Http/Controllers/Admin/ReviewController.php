<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Review;
use App\Notifications\DecisionNotification;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $status = is_string($request->input('status')) ? $request->input('status') : null;
        $reviews = Review::with(['speaker', 'organiser', 'booking'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE WHEN status='pending' THEN 0 ELSE 1 END")
            ->latest('id')->paginate(20)->withQueryString();
        return view('admin.reviews.index', compact('reviews', 'status'));
    }

    public function approve(Request $request, Review $review)
    {
        if ($review->status !== 'pending') {
            return back()->withErrors(['review' => 'শুধু অপেক্ষমাণ রিভিউ অনুমোদন করা যায়।']);
        }
        $review->update(['status' => 'approved']);
        ActivityLog::record($request->user(), 'review.approved', $review);
        \App\Support\SafeNotify::send($review->organiser, new DecisionNotification(
            'review_approved', 'আপনার রিভিউ প্রকাশিত হয়েছে',
            $review->speaker->name.'-এর প্রোফাইলে আপনার রিভিউ এখন দেখা যাচ্ছে।',
            $review->booking_id ? route('bookings.show', $review->booking_id) : route('organiser.dashboard'),
        ));
        return back()->with('status', 'রিভিউ প্রকাশ করা হয়েছে।');
    }

    public function reject(Request $request, Review $review)
    {
        if ($review->status !== 'pending') {
            return back()->withErrors(['review' => 'শুধু অপেক্ষমাণ রিভিউ বাতিল করা যায়।']);
        }
        $data = $request->validate(['rejection_reason' => 'nullable|string|max:1000']);
        $review->update(['status' => 'rejected', 'rejection_reason' => $data['rejection_reason'] ?? null]);
        ActivityLog::record($request->user(), 'review.rejected', $review, [
            'reason' => $data['rejection_reason'] ?? null,
        ]);
        \App\Support\SafeNotify::send($review->organiser, new DecisionNotification(
            'review_rejected', 'আপনার রিভিউ প্রকাশ করা হয়নি',
            $review->speaker->name.'-এর জন্য দেওয়া রিভিউটি যাচাইয়ের পর প্রকাশ করা হয়নি।'
                .(! empty($data['rejection_reason']) ? ' কারণ: '.$data['rejection_reason'] : ''),
            route('organiser.dashboard'),
        ));
        return back()->with('status', 'রিভিউ বাতিল হয়েছে।');
    }
}

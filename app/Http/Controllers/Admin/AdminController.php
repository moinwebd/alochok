<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\PremiumRequest;
use App\Models\Question;
use App\Models\Report;
use App\Models\Review;
use App\Models\Speaker;
use App\Models\VerificationApplication;

class AdminController extends Controller
{
    public function dashboard()
    {
        return view('admin.dashboard', [
            'pendingApplications' => VerificationApplication::pending()->count(),
            'publishedSpeakers' => Speaker::published()->verified()->count(),
            'requestedBookings' => Booking::where('status', 'requested')->count(),
            'confirmedBookings' => Booking::where('status', 'confirmed')->count(),
            'pendingReviews' => Review::where('status', 'pending')->count(),
            'pendingReports' => Report::where('status', 'pending')->count(),
            'pendingPremium' => PremiumRequest::where('status', 'pending')->count(),
            'pendingPayments' => BookingPayment::where('status', 'pending')->count(),
            'pendingQuestions' => Question::whereIn('status', ['pending', 'answered'])->count(),
            'draftPosts' => BlogPost::where('status', 'draft')->count(),
            'prospectsNotContacted' => \App\Models\Prospect::where('status', 'not_contacted')->count(),
            'prospectsInProgress' => \App\Models\Prospect::whereIn('status', ['contacted', 'verification_in_progress'])->count(),
            'prospectsVerified' => \App\Models\Prospect::where('status', 'verified')->count(),
            'unreadContact' => \App\Models\ContactMessage::whereNull('read_at')->count(),
            'reverifyDue' => Speaker::where('verified', true)->whereNotNull('reverify_due_at')
                ->where('reverify_due_at', '<=', now())->with('user')->orderBy('reverify_due_at')->take(10)->get(),
            'recentApplications' => VerificationApplication::pending()->with('speaker')->latest()->take(8)->get(),
            'recentBookings' => Booking::with('speaker', 'organiser')->latest()->take(8)->get(),
        ]);
    }
}

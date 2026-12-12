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
        // Re-verification due: only live (published + verified)
        // profiles — a draft/unpublished profile is not flagged
        // here; its due date still shows on its own page.
        $reverifyQuery = Speaker::where('verified', true)->where('status', 'published')
            ->whereNotNull('reverify_due_at')->where('reverify_due_at', '<=', now());

        return view('admin.dashboard', [
            'pendingApplications' => VerificationApplication::pending()->count(),
            'publishedSpeakers' => Speaker::published()->verified()->count(),
            'requestedBookings' => Booking::where('status', 'requested')->count(),
            'confirmedBookings' => Booking::where('status', 'confirmed')->count(),
            'pendingReviews' => Review::where('status', 'pending')->count(),
            'pendingReports' => Report::where('status', 'pending')->count(),
            'pendingPremium' => PremiumRequest::where('status', 'pending')->count(),
            'pendingPayments' => BookingPayment::where('status', 'pending')->count(),
            'pendingQuestions' => Question::where('status', 'answered')->count(),
            'unansweredQuestions' => Question::where('status', 'pending')->count(),
            'draftPosts' => BlogPost::where('status', 'draft')->count(),
            'prospectsNotContacted' => \App\Models\Prospect::where('status', 'not_contacted')->count(),
            'prospectsInProgress' => \App\Models\Prospect::whereIn('status', ['contacted', 'verification_in_progress'])->count(),
            'prospectsVerified' => \App\Models\Prospect::where('status', 'verified')->count(),
            'unreadContact' => \App\Models\ContactMessage::whereNull('read_at')->count(),
            'reverifyDue' => (clone $reverifyQuery)
                ->with(['user', 'applications' => fn ($q) => $q->where('is_reverification', true)->latest('id')])
                ->orderBy('reverify_due_at')->take(10)->get(),
            'reverifyDueTotal' => (clone $reverifyQuery)->count(),
            'prospectsTotal' => \App\Models\Prospect::count(),
            // Recent activity panels: real latest records with
            // their true status — no dummy rows.
            'recentApplications' => VerificationApplication::with('speaker')->latest()->take(5)->get(),
            'recentBookings' => Booking::with('speaker', 'organiser')->latest()->take(5)->get(),
            'recentThreads' => \App\Models\ChatThread::with(['speaker', 'organiser'])
                ->whereNotNull('last_message_at')
                ->orderByDesc('last_message_at')->take(5)->get(),
            'recentContactMessages' => \App\Models\ContactMessage::latest()->take(5)->get(),
        ]);
    }
}

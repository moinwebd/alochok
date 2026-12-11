<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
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
            'recentApplications' => VerificationApplication::pending()->with('speaker')->latest()->take(8)->get(),
            'recentBookings' => Booking::with('speaker', 'organiser')->latest()->take(8)->get(),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Organiser;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\WaitlistEntry;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $bookings = Booking::where('organiser_id', $user->id)
            ->with('speaker')->orderByDesc('created_at')->paginate(15);
        $waitlist = WaitlistEntry::where('organiser_id', $user->id)
            ->with('speaker')->orderBy('date')->get();

        return view('organiser.dashboard', compact('bookings', 'waitlist'));
    }
}

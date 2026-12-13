<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\Speaker;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function store(Request $request, Speaker $speaker)
    {
        // Only public profiles can be reported, and never your own.
        abort_unless($speaker->status === 'published' && $speaker->verified, 404);
        abort_if($request->user()?->managesSpeaker($speaker), 403, 'নিজের প্রোফাইলে রিপোর্ট করা যায় না।');

        $data = $request->validate([
            'reason' => 'required|string|max:255',
            'details' => 'nullable|string|max:1000',
            // Honeypot: invisible to people, bots fill it in.
            'website' => 'prohibited',
        ], [
            'website.prohibited' => 'ফরমটি আবার যাচাই করে পাঠান।',
        ]);

        Report::create([
            'reportable_type' => Speaker::class,
            'reportable_id' => $speaker->id,
            'reporter_id' => $request->user()?->id,
            'reason' => $data['reason'],
            'details' => $data['details'] ?? null,
        ]);

        return back()->with('status', 'রিপোর্ট জমা হয়েছে। অ্যাডমিন যাচাই করে দেখবেন।');
    }
}

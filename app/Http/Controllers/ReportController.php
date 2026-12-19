<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\Speaker;
use App\Models\User;
use App\Notifications\DecisionNotification;
use App\Support\SafeNotify;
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

        $report = Report::create([
            'reportable_type' => Speaker::class,
            'reportable_id' => $speaker->id,
            'reporter_id' => $request->user()?->id,
            'reason' => $data['reason'],
            'details' => $data['details'] ?? null,
        ]);

        // Tell every active admin at once (queued mail + in-app),
        // so a report never waits unseen. The free-text details
        // stay behind the admin login — they may contain phone or
        // other personal data, so they never go in the mail.
        User::where('is_admin', true)->whereNull('disabled_at')->each(
            fn (User $admin) => SafeNotify::send($admin, new DecisionNotification(
                'profile_report_submitted',
                'নতুন প্রোফাইল রিপোর্ট জমা হয়েছে',
                $speaker->name.' — এই বক্তার প্রোফাইলে রিপোর্ট জমা হয়েছে। কারণ: '.$data['reason'].'। অ্যাডমিন প্যানেলে যাচাই করে দেখুন।',
                route('admin.reports.index'),
                ['report_id' => $report->id, 'speaker_id' => $speaker->id],
            ))
        );

        return back()->with('status', 'রিপোর্ট জমা হয়েছে। অ্যাডমিন যাচাই করে দেখবেন।');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\VerificationApplication;
use App\Services\VerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VerificationController extends Controller
{
    public function index()
    {
        $applications = VerificationApplication::with('speaker', 'user')
            ->orderByRaw("CASE WHEN status='pending' THEN 0 ELSE 1 END")
            ->latest()->paginate(20);

        return view('admin.verification.index', compact('applications'));
    }

    public function show(VerificationApplication $application)
    {
        $application->load('speaker.district', 'speaker.division', 'user', 'reviewedBy');
        return view('admin.verification.show', compact('application'));
    }

    /** Admin-only download of an uploaded verification document. */
    public function document(VerificationApplication $application, string $kind)
    {
        $path = $kind === 'nid'
            ? $application->nid_document_path
            : $application->certificate_document_path;
        abort_unless($path && Storage::disk('private')->exists($path), 404);

        return Storage::disk('private')->download(
            $path,
            ($kind === 'nid' ? 'nid-' : 'certificate-').$application->id.'.'.pathinfo($path, PATHINFO_EXTENSION)
        );
    }

    /** Toggle one of the 4 steps + notes (admin-only). */
    public function updateSteps(Request $request, VerificationApplication $application)
    {
        if ($application->status !== 'pending') {
            return back()->withErrors(['application' => 'এই আবেদনটি ইতিমধ্যে নিষ্পত্তি হয়েছে — ধাপ বদলানো যাবে না।']);
        }
        $data = $request->validate([
            'step_identity' => 'nullable|boolean',
            'step_video_call' => 'nullable|boolean',
            'step_institution' => 'nullable|boolean',
            'step_social' => 'nullable|boolean',
            'video_call_notes' => 'nullable|string|max:2000',
            'institution_notes' => 'nullable|string|max:2000',
        ]);
        $application->update([
            'step_identity' => $request->boolean('step_identity'),
            'step_video_call' => $request->boolean('step_video_call'),
            'step_institution' => $request->boolean('step_institution'),
            'step_social' => $request->boolean('step_social'),
            'video_call_notes' => $data['video_call_notes'] ?? null,
            'institution_notes' => $data['institution_notes'] ?? null,
        ]);
        ActivityLog::record($request->user(), 'verification.steps', $application->speaker);
        return back()->with('status', 'যাচাইয়ের ধাপ হালনাগাদ হয়েছে।');
    }

    public function approve(Request $request, VerificationApplication $application, VerificationService $service)
    {
        $service->approve($application, $request->user());
        return redirect()->route('admin.verification.index')
            ->with('status', $application->is_reverification
                ? 'পুনঃযাচাই সম্পন্ন হয়েছে — মেয়াদ এক বছর বাড়ানো হয়েছে, প্রোফাইল প্রকাশিতই আছে।'
                : 'প্রোফাইল যাচাই করে প্রকাশ করা হয়েছে।');
    }

    public function reject(Request $request, VerificationApplication $application, VerificationService $service)
    {
        $data = $request->validate(['reason' => 'required|string|max:1000']);
        $service->reject($application, $request->user(), $data['reason']);
        return redirect()->route('admin.verification.index')
            ->with('status', $application->is_reverification
                ? 'পুনঃযাচাই বাতিল হয়েছে — প্রোফাইল আপাতত প্রকাশিতই আছে, ড্যাশবোর্ডে পতাকা থাকবে। আবার শুরু করুন অথবা প্রকাশ থেকে সরান।'
                : 'আবেদন বাতিল হয়েছে — কারণ জানানো হয়েছে।');
    }
}

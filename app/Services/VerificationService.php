<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Speaker;
use App\Models\User;
use App\Models\VerificationApplication;
use App\Notifications\DecisionNotification;
use App\Notifications\VerificationDecisionNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The verification centre: approve only when all 4 steps are done,
 * reject with a written reason. Approving publishes the profile and
 * sets the yearly re-verification due date.
 *
 * Re-verification: a verified speaker cannot apply again themselves
 * (ApplicationController turns them away), so the ADMIN starts the
 * yearly re-verification from the speaker page. The profile stays
 * verified and published the whole time — there is no downtime.
 * Re-approval extends reverify_due_at by a year. Rejecting a
 * re-verification is deliberately conservative: the profile stays
 * verified/published and the (past) due date keeps it flagged on
 * the admin dashboard, so the admin consciously decides whether to
 * retry or unpublish — a rejected re-check never silently takes a
 * live profile down.
 */
class VerificationService
{
    /** Same-name speaker/application warning, shared by every creation path. */
    public static function duplicateWarningFor(Speaker $speaker): bool
    {
        return Speaker::where('name', $speaker->name)
                ->whereKeyNot($speaker->id)
                ->exists()
            || VerificationApplication::where('speaker_id', '!=', $speaker->id)
                ->where('status', 'pending')
                ->whereHas('speaker', fn ($q) => $q->where('name', $speaker->name))
                ->exists();
    }

    /**
     * Admin-initiated re-verification for an already verified
     * speaker. Bypasses the self-application block on purpose —
     * the duplicate guard that matters (one pending application
     * per speaker) is enforced here instead.
     */
    public function startReverification(Speaker $speaker, User $admin): VerificationApplication
    {
        if (! $speaker->verified) {
            throw ValidationException::withMessages([
                'reverify' => 'শুধু যাচাইকৃত বক্তার পুনঃযাচাই শুরু করা যায়।',
            ]);
        }
        if ($speaker->applications()->where('status', 'pending')->exists()) {
            throw ValidationException::withMessages([
                'reverify' => 'এই বক্তার একটি যাচাই আবেদন ইতিমধ্যে অপেক্ষমাণ আছে — আগে সেটি নিষ্পত্তি করুন।',
            ]);
        }

        return DB::transaction(function () use ($speaker, $admin) {
            $speaker = Speaker::whereKey($speaker->id)->lockForUpdate()->firstOrFail();
            if ($speaker->applications()->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages([
                    'reverify' => 'এই বক্তার একটি যাচাই আবেদন ইতিমধ্যে অপেক্ষমাণ আছে — আগে সেটি নিষ্পত্তি করুন।',
                ]);
            }
            $application = VerificationApplication::create([
                'speaker_id' => $speaker->id,
                // Owner of record when linked; otherwise the admin
                // who started it (the column is not nullable).
                'user_id' => $speaker->user_id ?? $admin->id,
                'status' => 'pending',
                'is_reverification' => true,
                'duplicate_warning' => self::duplicateWarningFor($speaker),
            ]);
            $speaker->verificationHistories()->create([
                'application_id' => $application->id,
                'action' => 'reverification_started',
                'note' => 'অ্যাডমিন পুনঃযাচাই শুরু করেছেন। প্রোফাইল প্রকাশিতই থাকবে।',
                'admin_id' => $admin->id,
            ]);
            ActivityLog::record($admin, 'verification.reverification_started', $speaker);

            if ($speaker->user) {
                \App\Support\SafeNotify::send($speaker->user, new DecisionNotification(
                    'reverification_started', 'আপনার প্রোফাইলের পুনঃযাচাই শুরু হয়েছে',
                    'বার্ষিক পুনঃযাচাই শুরু হয়েছে। যাচাই চলাকালীন আপনার প্রোফাইল প্রকাশিতই থাকবে — কোনো বিরতি হবে না।',
                    route('speaker.dashboard'),
                ));
            }

            return $application;
        });
    }

    public function approve(VerificationApplication $application, User $admin): VerificationApplication
    {
        if ($application->status !== 'pending') {
            throw ValidationException::withMessages([
                'application' => 'এই আবেদনটি ইতিমধ্যে নিষ্পত্তি হয়েছে।',
            ]);
        }
        if (! $application->allStepsDone()) {
            throw ValidationException::withMessages([
                'application' => 'অনুমোদনের আগে ৪টি ধাপই সম্পন্ন করতে হবে।',
            ]);
        }
        // NID is mandatory for verification (Moin, 15 Dec 2026).
        // The application form requires it, but older applications
        // and admin-created ones (owner link / prospect convert)
        // may have none — those cannot be approved until the
        // speaker re-applies with an NID (reject with that reason).
        // Re-verification is exempt: the speaker was already
        // verified once and there is no NID upload path in the
        // re-check flow, so blocking it would trap a live profile.
        if (! $application->is_reverification
            && ! $application->nid_document_path
            && ! $application->speaker->applications()
                ->whereNotNull('nid_document_path')->exists()) {
            throw ValidationException::withMessages([
                'application' => 'এই আবেদনে এনআইডি জমা হয়নি — এনআইডি ছাড়া যাচাই অনুমোদন করা যাবে না। আবেদনটি বাতিল করে কারণে লিখুন যেন বক্তা এনআইডিসহ আবার আবেদন করেন।',
            ]);
        }

        return DB::transaction(function () use ($application, $admin) {
            $application = VerificationApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            if ($application->status !== 'pending' || ! $application->allStepsDone()) {
                throw ValidationException::withMessages([
                    'application' => 'এই আবেদনটি ইতিমধ্যে নিষ্পত্তি হয়ে গেছে অথবা ধাপ অসম্পূর্ণ।',
                ]);
            }
            $application->update([
                'status' => 'approved',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            $speaker = $application->speaker;
            // verified/status are not mass-assignable; approving
            // (or re-approving) also clears any re-review flag.
            $speaker->forceFill([
                'verified' => true,
                'needs_re_review' => false,
                're_review_requested_at' => null,
                're_review_fields' => null,
                'verified_at' => now(),
                'verified_what' => $application->verifiedWhat(),
                'reverify_due_at' => now()->addYear(),
                // A first approval publishes. A re-verification
                // approval preserves the current publication state:
                // a live profile never went down, and a profile the
                // admin deliberately unpublished is not silently
                // put back up by a re-check.
                'status' => $application->is_reverification ? $speaker->status : 'published',
            ])->save();

            $speaker->applications()->where('id', '!=', $application->id)
                ->where('status', 'pending')->update(['status' => 'rejected', 'rejection_reason' => 'অন্য আবেদনে অনুমোদিত হয়েছে।', 'reviewed_by' => $admin->id, 'reviewed_at' => now()]);

            $speaker->verificationHistories()->create([
                'application_id' => $application->id,
                'action' => 'approved',
                'note' => $application->is_reverification
                    ? 'পুনঃযাচাই সম্পন্ন — পরের মেয়াদ এক বছর বাড়ানো হয়েছে।'
                    : '৪ ধাপ যাচাই সম্পন্ন।',
                'admin_id' => $admin->id,
            ]);
            ActivityLog::record($admin, 'verification.approved', $speaker, [
                'reverification' => (bool) $application->is_reverification,
            ]);
            // Keep the prospect pipeline in sync with reality — only
            // a verified AND published speaker counts as verified.
            if ($speaker->status === 'published') {
                $speaker->prospect?->update(['status' => 'verified', 'rejection_reason' => null]);
            }

            if ($application->is_reverification) {
                \App\Support\SafeNotify::send($speaker->user, new DecisionNotification(
                    'reverification_approved', 'পুনঃযাচাই সম্পন্ন হয়েছে',
                    'আপনার প্রোফাইলের বার্ষিক পুনঃযাচাই সম্পন্ন হয়েছে — পরের পুনঃযাচাই '
                        .$speaker->reverify_due_at->format('d M Y').' তারিখে। প্রোফাইল প্রকাশিতই আছে।',
                    route('speaker.dashboard'),
                ));
            } else {
                \App\Support\SafeNotify::send($application->user, new VerificationDecisionNotification($application, true));
            }

            return $application->fresh();
        });
    }

    public function reject(VerificationApplication $application, User $admin, string $reason): VerificationApplication
    {
        if ($application->status !== 'pending') {
            throw ValidationException::withMessages([
                'application' => 'এই আবেদনটি ইতিমধ্যে নিষ্পত্তি হয়েছে।',
            ]);
        }
        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'reason' => 'বাতিলের কারণ লিখতে হবে।',
            ]);
        }

        return DB::transaction(function () use ($application, $admin, $reason) {
            $application = VerificationApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            if ($application->status !== 'pending') {
                throw ValidationException::withMessages([
                    'application' => 'এই আবেদনটি ইতিমধ্যে নিষ্পত্তি হয়ে গেছে।',
                ]);
            }
            $application->update([
                'status' => 'rejected',
                'rejection_reason' => $reason,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            // Rejecting a RE-verification deliberately leaves the
            // speaker verified and published with the due date in
            // the past: the dashboard keeps flagging it until the
            // admin retries the re-check or unpublishes on purpose.
            $application->speaker->verificationHistories()->create([
                'application_id' => $application->id,
                'action' => 'rejected',
                'note' => $application->is_reverification
                    ? 'পুনঃযাচাই বাতিল: '.$reason.' (প্রোফাইল প্রকাশিতই আছে — অ্যাডমিনের সিদ্ধান্ত বাকি।)'
                    : $reason,
                'admin_id' => $admin->id,
            ]);
            ActivityLog::record($admin, 'verification.rejected', $application->speaker, [
                'reason' => $reason,
                'reverification' => (bool) $application->is_reverification,
            ]);

            if ($application->is_reverification) {
                \App\Support\SafeNotify::send($application->speaker->user, new DecisionNotification(
                    'reverification_rejected', 'পুনঃযাচাই সম্পন্ন হয়নি',
                    'আপনার প্রোফাইলের পুনঃযাচাই সম্পন্ন করা যায়নি। কারণ: '.$reason
                        .' আপাতত প্রোফাইল প্রকাশিতই আছে — আমাদের টিম যোগাযোগ করবে।',
                    route('speaker.dashboard'),
                ));
            } else {
                \App\Support\SafeNotify::send($application->user, new VerificationDecisionNotification($application, false));
            }

            return $application->fresh();
        });
    }
}

<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use App\Models\VerificationApplication;
use App\Notifications\VerificationDecisionNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The verification centre: approve only when all 4 steps are done,
 * reject with a written reason. Approving publishes the profile and
 * sets the yearly re-verification due date.
 */
class VerificationService
{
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

        return DB::transaction(function () use ($application, $admin) {
            $application->update([
                'status' => 'approved',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            $speaker = $application->speaker;
            $speaker->update([
                'verified' => true,
                'verified_at' => now(),
                'verified_what' => $application->verifiedWhat(),
                'reverify_due_at' => now()->addYear(),
                'status' => 'published',
            ]);

            $speaker->applications()->where('id', '!=', $application->id)
                ->where('status', 'pending')->update(['status' => 'rejected', 'rejection_reason' => 'অন্য আবেদনে অনুমোদিত হয়েছে।']);

            $speaker->verificationHistories()->create([
                'application_id' => $application->id,
                'action' => 'approved',
                'note' => '৪ ধাপ যাচাই সম্পন্ন।',
                'admin_id' => $admin->id,
            ]);
            ActivityLog::record($admin, 'verification.approved', $speaker);
            // Keep the prospect pipeline in sync with reality.
            $speaker->prospect?->update(['status' => 'verified', 'rejection_reason' => null]);

            \App\Support\SafeNotify::send($application->user, new VerificationDecisionNotification($application, true));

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
            $application->update([
                'status' => 'rejected',
                'rejection_reason' => $reason,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            $application->speaker->verificationHistories()->create([
                'application_id' => $application->id,
                'action' => 'rejected',
                'note' => $reason,
                'admin_id' => $admin->id,
            ]);
            ActivityLog::record($admin, 'verification.rejected', $application->speaker, ['reason' => $reason]);

            \App\Support\SafeNotify::send($application->user, new VerificationDecisionNotification($application, false));

            return $application->fresh();
        });
    }
}

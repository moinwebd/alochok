<?php

namespace App\Console\Commands;

use App\Models\VerificationApplication;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Privacy promise (policy section 3, 18 Dec 2026): NID and
 * certificate images are deleted from the server within 30 days
 * of the verification decision. Runs daily.
 *
 * Applications decided before reviewed_at was recorded have no
 * decision date — those are never auto-purged; the count is
 * reported so the admin can decide manually.
 */
class PurgeVerificationDocuments extends Command
{
    protected $signature = 'verification:purge-documents';

    protected $description = 'Delete NID/certificate images 30 days after the verification decision.';

    public function handle(): int
    {
        $due = VerificationApplication::query()
            ->whereIn('status', ['approved', 'rejected'])
            ->whereNotNull('reviewed_at')
            ->where('reviewed_at', '<=', now()->subDays(30))
            ->where(fn ($q) => $q->whereNotNull('nid_document_path')
                ->orWhereNotNull('certificate_document_path'))
            ->get();

        foreach ($due as $application) {
            foreach (['nid_document_path', 'certificate_document_path'] as $field) {
                if ($application->$field) {
                    Storage::disk('private')->delete($application->$field);
                    $application->$field = null;
                }
            }
            $application->documents_deleted_at = now();
            $application->save();
            $this->info("Purged documents for application #{$application->id}.");
        }

        $undated = VerificationApplication::query()
            ->whereIn('status', ['approved', 'rejected'])
            ->whereNull('reviewed_at')
            ->where(fn ($q) => $q->whereNotNull('nid_document_path')
                ->orWhereNotNull('certificate_document_path'))
            ->count();
        if ($undated > 0) {
            $this->warn("{$undated} decided application(s) have documents but no decision date — not purged, needs manual review.");
        }

        $this->info("Purged documents for {$due->count()} application(s).");

        return self::SUCCESS;
    }
}

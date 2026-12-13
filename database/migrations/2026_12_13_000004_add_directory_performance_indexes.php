<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Directory performance indexes (audit H8). The directory, home and
 * free-on-date queries filter speakers by status/verified plus
 * category, division, district and sample flag, and the ranking
 * aggregates count per speaker over bookings, reviews, questions,
 * slots and active premium requests. Existing indexes covered only
 * (status, verified), district_id, and a few (speaker_id, ...) pairs;
 * these fill the gaps so the queries stay indexed as the speaker
 * count grows. Guarded with hasIndex so re-running on a database
 * that already has an index (e.g. created by hand) cannot fail.
 */
return new class extends Migration
{
    /** @var array<string, array<string, array<int, string>>> table => index name => columns */
    private array $indexes = [
        'speakers' => [
            'speakers_directory_category_index' => ['status', 'verified', 'category'],
            'speakers_directory_division_index' => ['status', 'verified', 'division_id'],
            'speakers_directory_sample_index' => ['status', 'verified', 'is_sample'],
            'speakers_division_id_index' => ['division_id'],
            'speakers_category_index' => ['category'],
            'speakers_fee_type_index' => ['fee_type'],
        ],
        'premium_requests' => [
            // Active-premium check: approved and not yet expired.
            'premium_requests_active_index' => ['speaker_id', 'status', 'expires_at'],
        ],
        'schedule_slots' => [
            // Free-on-date exclusion by day + slot status.
            'schedule_slots_date_status_index' => ['date', 'status'],
        ],
        'bookings' => [
            'bookings_speaker_status_index' => ['speaker_id', 'status'],
        ],
        'reviews' => [
            'reviews_speaker_status_index' => ['speaker_id', 'status'],
        ],
        'questions' => [
            'questions_speaker_created_index' => ['speaker_id', 'created_at'],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($indexes as $name => $columns) {
                if (Schema::hasIndex($table, $name)) {
                    continue;
                }
                Schema::table($table, function (Blueprint $blueprint) use ($columns, $name) {
                    $blueprint->index($columns, $name);
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach (array_keys($indexes) as $name) {
                if (! Schema::hasIndex($table, $name)) {
                    continue;
                }
                Schema::table($table, function (Blueprint $blueprint) use ($name) {
                    $blueprint->dropIndex($name);
                });
            }
        }
    }
};

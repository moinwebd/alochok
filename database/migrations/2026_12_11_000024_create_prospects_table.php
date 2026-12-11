<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin-only prospect pipeline for the 20 APPROVED candidate
 * speakers. Prospects are NEVER public: they never appear on any
 * public page, never carry a verified badge, and are never
 * searchable until they pass verification and become speakers.
 *
 * Data comes ONLY from the approved list file + onboarding pack —
 * no new research, no invented degrees, fees or schedules.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prospects', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->string('slug')->unique();
            $table->string('base_location')->nullable();
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category', 30)->default('islamic');
            // Topics as written in the approved list (Bengali strings).
            $table->json('topics')->nullable();
            $table->string('facebook_url')->nullable();
            $table->string('youtube_url')->nullable();
            $table->string('website_url')->nullable();
            $table->string('email')->nullable();
            // What public route exists to reach them (description).
            $table->text('contact_route')->nullable();
            // found | partial | not_found
            $table->string('contact_route_status', 20)->default('not_found');
            $table->text('contact_route_note')->nullable();
            // not_contacted | contacted | verification_in_progress | verified | rejected
            $table->string('status', 30)->default('not_contacted');
            $table->text('rejection_reason')->nullable();
            // 6-step checklist from the onboarding pack:
            // identity, degree, official_link, fee, schedule, contact_person
            // each 'pending' | 'done'.
            $table->json('verification_checklist')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('speaker_id')->nullable()->constrained('speakers')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prospects');
    }
};

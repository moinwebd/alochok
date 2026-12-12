<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin-dashboard fixes (12 Dec 2026):
 * - reports.admin_notes: internal note recorded on resolve/dismiss.
 * - reviews.rejection_reason: why a review was not published.
 * - verification_applications.is_reverification: marks the yearly
 *   re-verification application an admin starts for an already
 *   verified speaker, so approval/rejection can keep the profile
 *   published instead of treating it like a first application.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->text('admin_notes')->nullable();
        });
        Schema::table('reviews', function (Blueprint $table) {
            $table->text('rejection_reason')->nullable();
        });
        Schema::table('verification_applications', function (Blueprint $table) {
            $table->boolean('is_reverification')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn('admin_notes');
        });
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn('rejection_reason');
        });
        Schema::table('verification_applications', function (Blueprint $table) {
            $table->dropColumn('is_reverification');
        });
    }
};

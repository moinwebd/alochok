<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('verification_applications', function (Blueprint $table) {
            // When the applicant ticked the mandatory consent box
            // (privacy policy, 18 Dec 2026). Null for applications
            // submitted before consent existed.
            $table->timestamp('consent_given_at')->nullable();
            // When the NID/certificate images were purged, 30 days
            // after the verification decision.
            $table->timestamp('documents_deleted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('verification_applications', function (Blueprint $table) {
            $table->dropColumn(['consent_given_at', 'documents_deleted_at']);
        });
    }
};

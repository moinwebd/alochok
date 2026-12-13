<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Audit H4: after verification, identity fields (designation,
 * institution, education, topics, demo/social links, photo, bio)
 * stay editable, but the edit flags the profile for admin
 * re-review. The verified badge stays up until the admin clears
 * the flag or re-verifies.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('speakers', function (Blueprint $table) {
            $table->boolean('needs_re_review')->default(false);
            $table->timestamp('re_review_requested_at')->nullable();
            $table->json('re_review_fields')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('speakers', function (Blueprint $table) {
            $table->dropColumn(['needs_re_review', 're_review_requested_at', 're_review_fields']);
        });
    }
};

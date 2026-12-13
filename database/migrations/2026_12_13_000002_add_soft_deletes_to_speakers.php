<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Admin speaker delete is a SOFT delete (Moin, 13 Dec 2026):
     * the profile disappears everywhere public, but bookings,
     * reviews, chat and verification history stay intact and the
     * admin can restore the profile to its previous state.
     */
    public function up(): void
    {
        Schema::table('speakers', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('speakers', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};

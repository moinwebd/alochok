<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Speaker categories (roadmap step 6, early): Islamic speaker is the
 * launch category; general / career / business advisors are added
 * now so the directory can grow without a schema change later.
 * Existing speakers keep 'islamic' — no behaviour changes for them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('speakers', function (Blueprint $table) {
            $table->string('category', 30)->default('islamic')->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('speakers', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }
};

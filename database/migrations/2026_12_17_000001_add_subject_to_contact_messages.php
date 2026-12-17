<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('contact_messages', 'subject')) {
            Schema::table('contact_messages', function (Blueprint $table) {
                // Topic key from ContactMessage::SUBJECTS; nullable so
                // messages stored before this column stay valid.
                $table->string('subject', 40)->nullable()->after('email');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('contact_messages', 'subject')) {
            Schema::table('contact_messages', function (Blueprint $table) {
                $table->dropColumn('subject');
            });
        }
    }
};

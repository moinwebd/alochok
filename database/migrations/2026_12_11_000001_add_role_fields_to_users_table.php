<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Roles: admin (panel only), speaker, assistant (a speaker's
            // helper — books and chats on the speaker's behalf),
            // organiser (books speakers). Default organiser.
            $table->string('role')->default('organiser')->after('password');
            $table->boolean('is_admin')->default(false)->after('role');
            // Private contact number. NEVER shown publicly — only used
            // for booking contact after a booking is confirmed.
            $table->string('phone')->nullable()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'is_admin', 'phone']);
        });
    }
};

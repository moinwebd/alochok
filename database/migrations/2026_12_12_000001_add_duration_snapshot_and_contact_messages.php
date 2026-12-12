<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Premium request duration snapshot, like the price snapshot:
        // approving later must use the terms the speaker requested.
        if (! Schema::hasColumn('premium_requests', 'duration_days')) {
            Schema::table('premium_requests', function (Blueprint $table) {
                $table->integer('duration_days')->nullable()->after('price_bdt');
            });
        }

        // Contact messages are stored first, then emailed — a mail
        // failure must never silently lose a visitor's message.
        if (! Schema::hasTable('contact_messages')) {
            Schema::create('contact_messages', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email');
                $table->text('message');
                $table->boolean('email_sent')->default(false);
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
        if (Schema::hasColumn('premium_requests', 'duration_days')) {
            Schema::table('premium_requests', function (Blueprint $table) {
                $table->dropColumn('duration_days');
            });
        }
    }
};

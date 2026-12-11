<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('speakers', function (Blueprint $table) {
            // WhatsApp button: shown publicly ONLY when the speaker is
            // premium AND has opted in. Number stays hidden otherwise.
            $table->string('whatsapp_number')->nullable();
            $table->boolean('whatsapp_opt_in')->default(false);
            // Premium-only extra demo / gallery slots.
            $table->string('demo_video_url_3')->nullable();
            $table->string('demo_video_url_4')->nullable();
            $table->json('gallery_images')->nullable();
        });

        Schema::table('bookings', function (Blueprint $table) {
            // Draft commission percent (5–10% in the plan). Marked draft
            // everywhere it is shown; nothing is charged automatically.
            $table->decimal('commission_percent', 5, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('speakers', function (Blueprint $table) {
            $table->dropColumn([
                'whatsapp_number', 'whatsapp_opt_in',
                'demo_video_url_3', 'demo_video_url_4', 'gallery_images',
            ]);
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('commission_percent');
        });
    }
};

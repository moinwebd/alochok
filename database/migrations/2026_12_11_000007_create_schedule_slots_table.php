<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('speaker_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            // free | pending (held by a request) | booked | blocked
            $table->string('status')->default('free');
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            // District of the booked event — shown PUBLICLY on booked
            // days (helps nearby organisers). Organiser name never shown.
            $table->string('district')->nullable();
            // Admin-only note (e.g. "imported from old diary").
            $table->string('note')->nullable();
            $table->timestamps();

            $table->unique(['speaker_id', 'date']);
            $table->index(['speaker_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_slots');
    }
};

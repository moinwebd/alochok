<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('speaker_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organiser_id')->constrained('users')->cascadeOnDelete();
            $table->date('date');
            // requested | confirmed | cancelled | completed | expired
            $table->string('status')->default('requested');
            $table->string('event_type')->nullable();
            $table->string('district')->nullable();
            $table->string('venue')->nullable();
            $table->text('details')->nullable();
            // Private contact — visible only to the two parties and admin.
            $table->string('contact_phone')->nullable();
            $table->string('contact_email')->nullable();
            // 72-hour hold on a requested booking; then auto-release.
            $table->timestamp('hold_expires_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->text('cancelled_reason')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            // Meeting link for online events — set after confirmation.
            $table->string('meeting_link')->nullable();
            $table->boolean('created_by_admin')->default(false);
            $table->timestamps();

            $table->index(['speaker_id', 'date']);
            $table->index(['organiser_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};

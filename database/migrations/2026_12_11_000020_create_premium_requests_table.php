<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('premium_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('speaker_id')->constrained()->cascadeOnDelete();
            $table->foreignId('premium_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // pending | approved | rejected | expired
            $table->string('status')->default('pending');
            // Manual bKash/Nagad payment, verified by admin by hand.
            $table->string('payment_method')->nullable();
            $table->string('trx_id')->nullable();
            // Price snapshot at request time (plan price may change).
            $table->integer('price_bdt')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['speaker_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('premium_requests');
    }
};

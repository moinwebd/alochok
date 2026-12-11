<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->cascadeOnDelete();
            // Advance payment record only — NO live gateway, NO real
            // money moves through this site. Manual bKash/Nagad.
            $table->integer('amount_bdt');
            $table->string('payment_method')->nullable();
            $table->string('trx_id')->nullable();
            // pending | approved | rejected | refunded
            $table->string('status')->default('pending');
            // Draft commission (5–10%) — recorded for the record only.
            $table->decimal('commission_percent', 5, 2)->nullable();
            $table->integer('commission_amount_bdt')->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_payments');
    }
};

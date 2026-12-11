<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('premium_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->integer('price_bdt');
            $table->integer('duration_days')->default(30);
            $table->json('benefits')->nullable();
            $table->boolean('is_active')->default(true);
            // DRAFT prices — Moin sets the real prices before live.
            // Labelled draft in code, admin UI and public pages.
            $table->boolean('is_draft')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('premium_plans');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verification_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('speaker_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // pending | approved | rejected
            $table->string('status')->default('pending');
            // Admin-only documents, stored on the private disk.
            // NEVER exposed through any public route or serializer.
            $table->string('nid_document_path')->nullable();
            $table->string('certificate_document_path')->nullable();
            // The 4 verification steps from the plan.
            $table->boolean('step_identity')->default(false);
            $table->boolean('step_video_call')->default(false);
            $table->boolean('step_institution')->default(false);
            $table->boolean('step_social')->default(false);
            $table->text('video_call_notes')->nullable();
            $table->text('institution_notes')->nullable();
            // References: [{name, relation, phone}, ...] — admin only.
            $table->json('references')->nullable();
            $table->text('rejection_reason')->nullable();
            // True when another speaker/application already has this name.
            $table->boolean('duplicate_warning')->default(false);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_applications');
    }
};

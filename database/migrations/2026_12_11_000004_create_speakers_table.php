<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('speakers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assistant_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->string('slug')->unique();
            $table->string('photo_path')->nullable();
            $table->string('designation')->nullable();
            $table->string('designation_en')->nullable();
            $table->string('institution')->nullable();
            $table->foreignId('division_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            // Topics: keys from Speaker::TOPICS, e.g. ['tafsir','youth'].
            $table->json('topics')->nullable();
            $table->text('bio')->nullable();
            $table->text('bio_en')->nullable();
            // Education: [{degree, institution, year}, ...]
            $table->json('education')->nullable();
            $table->unsignedSmallInteger('experience_years')->nullable();
            $table->string('demo_video_url')->nullable();
            $table->string('demo_video_url_2')->nullable();
            $table->string('demo_audio_url')->nullable();
            $table->string('facebook_url')->nullable();
            $table->string('youtube_url')->nullable();
            // Fee: free | fixed | negotiable. Amounts in BDT, nullable.
            $table->string('fee_type')->default('negotiable');
            $table->unsignedInteger('fee_online')->nullable();
            $table->unsignedInteger('fee_inperson')->nullable();
            $table->boolean('online_available')->default(true);
            $table->boolean('allow_multiple_per_day')->default(false);
            // Verification — the product. verified_what lists which of
            // identity | degree | institution | social were checked.
            $table->boolean('verified')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->json('verified_what')->nullable();
            $table->timestamp('reverify_due_at')->nullable();
            // draft | published | rejected
            $table->string('status')->default('draft');
            // True only for the 5 clearly-labelled test speakers.
            $table->boolean('is_sample')->default(false);
            $table->unsignedInteger('views_count')->default(0);
            $table->timestamps();

            $table->index(['status', 'verified']);
            $table->index(['district_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('speakers');
    }
};

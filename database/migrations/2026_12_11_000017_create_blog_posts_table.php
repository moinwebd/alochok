<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blog_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('blog_categories')->nullOnDelete();
            // Author: an admin user, or the user who owns a verified speaker profile.
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->string('title_en')->nullable();
            $table->string('slug')->unique();
            $table->text('excerpt')->nullable();
            $table->text('excerpt_en')->nullable();
            $table->longText('body');
            $table->longText('body_en')->nullable();
            // Featured image: ≤200KB, JPEG/PNG/WebP — same rule as speaker photos.
            $table->string('featured_image_path')->nullable();
            // draft | published
            $table->string('status')->default('draft');
            $table->timestamp('published_at')->nullable();
            // Sample / demo content is always labelled as such.
            $table->boolean('is_sample')->default(false);
            // From a published Q&A answer, if any (plain id — no FK,
            // the questions table is created in a later migration).
            $table->unsignedBigInteger('question_id')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->timestamps();

            $table->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_posts');
    }
};

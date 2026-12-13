<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bengali-only (Moin, 13 Dec 2026): drop every English-content
 * column. The site has no English UI or translation function;
 * roman slugs are kept for URLs.
 */
return new class extends Migration
{
    /** @var array<string, array<int, string>> */
    private array $columns = [
        'divisions' => ['name_en'],
        'districts' => ['name_en'],
        'speakers' => ['name_en', 'designation_en', 'bio_en'],
        'blog_categories' => ['name_en'],
        'blog_posts' => ['title_en', 'excerpt_en', 'body_en'],
        'premium_plans' => ['name_en'],
        'prospects' => ['name_en'],
    ];

    public function up(): void
    {
        foreach ($this->columns as $table => $columns) {
            $existing = array_values(array_filter(
                $columns,
                fn ($column) => Schema::hasColumn($table, $column)
            ));
            if ($existing !== []) {
                Schema::table($table, function (Blueprint $blueprint) use ($existing) {
                    $blueprint->dropColumn($existing);
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->columns as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($table, $columns) {
                foreach ($columns as $column) {
                    if (! Schema::hasColumn($table, $column)) {
                        if (in_array($column, ['bio_en', 'excerpt_en'], true)) {
                            $blueprint->text($column)->nullable();
                        } elseif ($column === 'body_en') {
                            $blueprint->longText($column)->nullable();
                        } else {
                            $blueprint->string($column)->nullable();
                        }
                    }
                }
            });
        }
    }
};

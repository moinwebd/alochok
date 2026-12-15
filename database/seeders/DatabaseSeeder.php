<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Reference data + the admin account are safe anywhere.
        $this->call([
            DivisionDistrictSeeder::class,
            AdminUserSeeder::class,
            PremiumPlanSeeder::class,
        ]);

        // Dummy/demo data (sample speakers, sample blog posts)
        // was removed on the owner's instruction (15 Dec 2026)
        // and is no longer seeded anywhere. The prospect
        // candidate list is admin-only working data, still
        // kept out of production unless explicitly opted in.
        if (! app()->environment('production') || env('SEED_SAMPLE_DATA')) {
            $this->call([
                ProspectSeeder::class,
            ]);
        }
    }
}

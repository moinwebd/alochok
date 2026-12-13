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

        // Sample/demo data must never land in production by
        // accident (audit M2): only seed it outside production,
        // or when explicitly opted in with SEED_SAMPLE_DATA=true.
        if (! app()->environment('production') || env('SEED_SAMPLE_DATA')) {
            $this->call([
                SampleSpeakerSeeder::class,
                BlogSeeder::class,
                ProspectSeeder::class,
            ]);
        }
    }
}

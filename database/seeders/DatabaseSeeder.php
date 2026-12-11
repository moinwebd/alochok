<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            DivisionDistrictSeeder::class,
            AdminUserSeeder::class,
            SampleSpeakerSeeder::class,
            PremiumPlanSeeder::class,
            BlogSeeder::class,
            ProspectSeeder::class,
        ]);
    }
}

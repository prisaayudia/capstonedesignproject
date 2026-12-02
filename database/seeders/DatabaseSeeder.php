<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     * Only creates the admin user account and the 3 food delivery platforms.
     * Campaign data, ad performances, SEO data, clustering results, and
     * report archives are intentionally left empty so the owner can input
     * their own real data.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            PlatformSeeder::class,
            // CampaignAndAdPerformanceSeeder::class  -- disabled: start with empty data
            // ReportArchiveSeeder::class             -- disabled: start with empty data
        ]);
    }
}

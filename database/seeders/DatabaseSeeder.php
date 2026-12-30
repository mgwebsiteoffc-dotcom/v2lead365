<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AddonSeeder::class,
            TestDataSeeder::class,
            SubscriptionPlanSeeder::class,
              SuperAdminSeeder::class,
        ]);
    }
}
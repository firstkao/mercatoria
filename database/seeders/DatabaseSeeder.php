<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
            SettingsSeeder::class,
            StoreSeeder::class,
            MerchCategorySeeder::class,
            PaymentMethodSeeder::class,
            DeveloperSeeder::class,
            GameSeeder::class,
            TagSeeder::class,
            EmailTemplateSeeder::class,
            PageSeeder::class,
            IndonesiaRegionsSeeder::class,
            OrderSequenceSeeder::class,
        ]);
    }
}

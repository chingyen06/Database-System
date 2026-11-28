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
            CategorySeeder::class,
            TagSeeder::class,
            UserSeeder::class,
            MerchantSeeder::class,
            GameSeeder::class,
            RequirementSeeder::class,
            MediaSeeder::class,
            PlayerSeeder::class,
            FriendSeeder::class,
            AdminSeeder::class,
            CartSeeder::class,
            LibrarySeeder::class,
        ]);
    }
}

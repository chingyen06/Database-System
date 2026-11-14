<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Tag;

class TagSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tags = require '/var/www/seed-data/Tags.php';

        foreach ($tags as $tagData) {
            Tag::updateOrCreate(
                ['name' => $tagData['name']],
                $tagData
            );
        }
    }
}

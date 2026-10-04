<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categoories = [
            [
                'name' => 'Adventure',
                'description' => 'Categories for adventure games',
            ],
            [
                'name' => 'Indie',
                'description' => 'Categories for indie games',
            ],
        ];

        foreach ($categoories as $category) {
            Category::create($category);
        }
    }
}

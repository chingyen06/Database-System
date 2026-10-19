<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Game;
use App\Models\Category;
use App\Models\Tag;
use App\Models\Merchant;

class GameSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $games = require '/var/www/seed-data/Games.php';

        foreach($games as $gameData){
            $category = Category::where(
                'name',
                $gameData['category']
            )->firstOrFail();

            $game = Game::updateOrCreate(
                ['name' => $gameData['name']],
                [
                    'category_id' => $category->id,
                    'description' => $gameData['description'],
                    'publish_at' => $gameData['publish_at'],
                    'sell_num' => $gameData['sell_num'],
                    'version' => $gameData['version'],
                    'price' => $gameData['price'],
                    'age_rate' => $gameData['age_rate'],
                    'last_update' => $gameData['last_update'],
                ]
            );

            $tagIds = [];
            foreach($gameData['tags'] as $tagName)
            {
                $tag = Tag::where('name', $tagName)->firstOrFail();
                $tagIds[] = $tag->id;
            }

            $game->tags()->sync($tagIds);
        }
    }
}

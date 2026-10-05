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
            $game = Game::updateOrCreate(
                [
                    'name' => $gameData['name']
                ],
                [
                    'description' => $gameData['description'],
                    'release_date' => $gameData['release_date'],
                    'status' => $gameData['status'],
                ]
            );

            // Attach categories to the game
            $categoryIds = [];
            foreach($gameData['categories'] as $categoryName){
                $category = Category::where('name', $categoryName)->firstOrFail();
                $categoryIds[] = $category->id;
            }
            $game->categories()->sync($categoryIds);

            // Attach tags to the game
            $tagIds = [];
            foreach($gameData['tags'] as $tagName){
                $tag = Tag::where('name', $tagName)->firstOrFail();
                $tagIds[] = $tag->id;
            }
            $game->tags()->sync($tagIds);

            // Attach merchants to the game
            $merchantIds = [];
            foreach($gameData['merchants'] as $merchantName){
                $merchant = Merchant::where('name', $merchantName)->firstOrFail();
                $merchantIds[] = $merchant->id;
            }
            $game->merchants()->sync($merchantIds);
        }
    }
}

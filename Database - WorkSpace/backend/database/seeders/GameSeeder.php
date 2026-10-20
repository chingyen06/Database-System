<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Game;
use App\Models\Category;
use App\Models\Tag;

class GameSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $games = require '/var/www/seed-data/Games.php';

        // Category
        foreach($games as $gameData){
            $category = Category::where(
                'name',
                $gameData['category']
            )->firstOrFail();

            // Game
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

            // Tag
            $tagIds = [];
            foreach($gameData['tags'] as $tagName)
            {
                $tag = Tag::where('name', $tagName)->firstOrFail();
                $tagIds[] = $tag->id;
            }

            $game->tags()->sync($tagIds);

            // Language
            $languages = array_unique($gameData['languages']);

            DB::table('game_languages')
                ->where('game_id', $game->id)
                ->whereNotIn('language', $languages)
                ->delete();

            $existingLanguages = DB::table('game_languages')
                ->where('game_id', $game->id)
                ->pluck('language')
                ->all();

            $newLanguages = array_diff($languages, $existingLanguages);

            $now = now();

            $languageRows = array_map(
                fn($language)=>[
                    'game_id' => $game->id,
                    'language' => $language,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                $newLanguages
            );

            if(!empty($languageRows)){
                DB::table('game_languages')->insert($languageRows);
            }

            //Platform
            $platforms = array_unique($gameData['platforms']);

            DB::table('game_platforms')
                ->where('game_id', $game->id)
                ->whereNotIn('platform', $platforms)
                ->delete();

            $existingPlatforms = DB::table('game_platforms')
                ->where('game_id', $game->id)
                ->pluck('platform')
                ->all();

            $newPlatforms = array_diff($platforms, $existingPlatforms);

            $now = now();

            $platformRows = array_map(
                fn($platform) => [
                    'game_id' => $game->id,
                    'platform' => $platform,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                $newPlatforms
            );

            if(!empty($platformRows)){
                DB::table('game_platforms')->insert($platformRows);
            }
        }
    }
}

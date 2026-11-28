<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Game;
use App\Models\Merchant;
use App\Models\Tag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class GameSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $games = require '/var/www/seed-data/Games.php';

        DB::transaction(function () use ($games): void {
            foreach ($games as $gameData) {
                $category = Category::where('name', $gameData['category'])->firstOrFail();
                $merchant = Merchant::where('name', $gameData['merchant'])->sole();

                $matches = Game::where('name', $gameData['name'])->lockForUpdate()->limit(2)->get();
                $game = $matches->first() ?? new Game(['name' => $gameData['name']]);
                if ($matches->count() > 1 || ($game->merchant_id !== null && (int) $game->merchant_id !== $merchant->id)) {
                    throw new RuntimeException("無法將種子遊戲「{$gameData['name']}」唯一對應到「{$merchant->name}」。");
                }

                $game->merchant()->associate($merchant);
                $game->fill([
                    'category_id' => $category->id,
                    'description' => $gameData['description'],
                    'publish_at' => $gameData['publish_at'],
                    'version' => $gameData['version'],
                    'price' => $gameData['price'],
                    'age_rate' => $gameData['age_rate'],
                    'last_update' => $gameData['last_update'],
                ])->save();

                // Tag
                $tagIds = [];
                foreach ($gameData['tags'] as $tagName) {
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
                    fn ($language) => [
                        'game_id' => $game->id,
                        'language' => $language,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    $newLanguages
                );

                if (! empty($languageRows)) {
                    DB::table('game_languages')->insert($languageRows);
                }

                // Platform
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
                    fn ($platform) => [
                        'game_id' => $game->id,
                        'platform' => $platform,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    $newPlatforms
                );

                if (! empty($platformRows)) {
                    DB::table('game_platforms')->insert($platformRows);
                }
            }
        });
    }
}

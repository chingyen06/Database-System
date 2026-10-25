<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Game;

class MediaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $mediaItems = require '/var/www/seed-data/Media.php';

        DB::transaction(function () use ($mediaItems){
            $gameNames = array_values(array_unique(
                array_column($mediaItems, 'game')
            ));

            $games = Game::whereIn('name', $gameNames)
                ->get()
                ->keyBy('name');

            foreach ($gameNames as $gameName){
                if(!$games->has($gameName)){
                    throw new \RuntimeException("Game not found: {$gameName}");
                }
            }

            DB::table('media')
                ->whereIn('game_id', $games->pluck('id')->all())
                ->delete();

            $now = now();
            $rows = [];

            foreach($mediaItems as $mediaData){
                $game = $games->get($mediaData['game']);

                $rows[] = [
                    'game_id' => $game->id,
                    'type' => $mediaData['type'],
                    'url' => $mediaData['url'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if(!empty($rows)){
                DB::table('media')->insert($rows);
            }
        });
    }
}
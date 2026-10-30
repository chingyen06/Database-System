<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Game;
use RuntimeException;

class MediaSeeder extends Seeder
{
    public function run(): void
    {
        $mediaList = require '/var/www/seed-data/Media.php';

        if (empty($mediaList)) {
            return;
        }

        DB::transaction(function () use ($mediaList) {
            $rows = [];
            $urlNos = [];
            $gameIds = [];

            foreach ($mediaList as $mediaData) {
                $game = Game::where(
                    'name',
                    $mediaData['game']
                )->first();

                if (!$game) {
                    throw new RuntimeException(
                        "Game not found: {$mediaData['game']}"
                    );
                }

                $gameId = $game->id;
                $gameIds[] = $gameId;

                if (!isset($urlNos[$gameId])) {
                    $urlNos[$gameId] = 1;
                }

                $rows[] = [
                    'game_id' => $gameId,
                    'url_no' => $urlNos[$gameId]++,
                    'type' => $mediaData['type'],
                    'url' => $mediaData['url'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            $gameIds = array_unique($gameIds);

            DB::table('media')
                ->whereIn('game_id', $gameIds)
                ->delete();

            DB::table('media')->insert($rows);
        });
    }
}

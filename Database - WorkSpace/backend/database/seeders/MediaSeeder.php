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

        DB::transaction(function () use ($mediaList) {
            $rows = [];
            $urlNos = [];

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
            DB::table('media')->delete();

            DB::table('media')->insert($rows);
        });
    }
}
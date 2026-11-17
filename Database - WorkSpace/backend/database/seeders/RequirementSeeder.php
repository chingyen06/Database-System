<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Game;

class RequirementSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $requirements = require '/var/www/seed-data/Requirements.php';

        DB::transaction(function () use ($requirements){
            $gameNames = array_values(array_unique(
                array_column($requirements, 'game')
            ));

            $games = Game::whereIn('name', $gameNames)
                ->get()
                ->keyBy('name');

            foreach($gameNames as $gameName){
                if(!$games->has($gameName)){
                    throw new \RuntimeException("Game not found: {$gameName}");
                }
            }

            DB::table('requirements')
                ->whereIn(
                    'game_id',
                    $games->pluck('id')->all()
                )
                ->delete();

            $now = now();
            $rows = [];
            $requirementIds = [];

            foreach($requirements as $requirementData){
                $game = $games->get($requirementData['game']);
                $requirementIds[$game->id] = ($requirementIds[$game->id] ?? 0) + 1;

                $rows[] = [
                    'game_id' => $game->id,
                    'requirement_id' => $requirementIds[$game->id],
                    'type' => $requirementData['type'],
                    'os' => trim($requirementData['os']),
                    'cpu' => $requirementData['cpu'],
                    'ram' => $requirementData['ram'],
                    'gpu' => $requirementData['gpu'],
                    'storage' => $requirementData['storage'],
                    'others' => $requirementData['others'] === null
                        ? null
                        : json_encode(
                            $requirementData['others'],
                            JSON_THROW_ON_ERROR
                        ),
                    'created_at' => $now,
                    'updated_at' => $now
                ];
            }
            if(!empty($rows)){
                DB::table('requirements')->insert($rows);
            }
        });
    }
}

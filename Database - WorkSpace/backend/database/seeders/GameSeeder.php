<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Game;
use App\Models\Category;

class GameSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $games = require '/var/www/seed-data/Games.php';

        foreach($games as $gameData){
            Game::updateOrCreate(
                [
                    'name' => $gameData['name']
                ],[
                    'description' => $gameData['description'],
                    'release_date' => $gameData['release_date'],
                    'status' => $gameData['status'],
                ]
            );
        }
    }
}

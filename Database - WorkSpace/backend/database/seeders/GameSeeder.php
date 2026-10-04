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

            // 取分類資料
            $categoryNames = $gameData['categories'];

            //categories 不屬於 games 資料表
            unset($gameData['categories']);

            // 建立或更新遊戲
            $game = Game::updateOrCreate(
                ['name' => $gameData['name']],
                $gameData
            );
            
            // 取得分類資料
            $categooryIds = [];
            foreach($categoryNames as $categoryName){
                $category = Category::firstOrCreate(
                    ['name' => $categoryName],
                    ['description' => "Categories for {$categoryName} games"],
                );
                $categooryIds[] = $category->id;
            }

            // 建立Game - Category關聯
            $game->categories()->sync($categooryIds);
        }
    }
}

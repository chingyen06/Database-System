<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Game;
use Illuminate\Http\JsonResponse;

class GameController extends Controller
{
    public function index(): JsonResponse
    {
        $games = Game::query()
            ->with([
                'category:id,name',
                'tags:id,name',
            ])
            ->get([
                'id',
                'category_id',
                'name',
                'description',
                'publish_at',
                'sell_num',
                'version',
                'price',
                'age_rate',
                'last_update',
            ]);

        $data = $games->map(function (Game $game){
            return [
                'id' => $game->id,
                'name' => $game->name,
                'description' => $game->description,
                'publish_at' =>$game->publish_at,
                'sell_num' => $game->sell_num,
                'version' => $game->version,
                'price' => $game->price,
                'age_rate' => $game->age_rate,
                'last_update' => $game->last_update,
                'category' => $game->category,
                'tags' => $game->tags,
            ];
        });

        return response()->json([
            'data' => $data,
        ]);
    }
}
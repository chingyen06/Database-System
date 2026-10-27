<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GameResource;
use App\Models\Game;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GameController extends Controller
{
    public function index(): AnonymousResourceCollection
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
        return GameResource::collection($games);
    }
}
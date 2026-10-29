<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GameResource;
use App\Models\Game;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;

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

    public function show(int $id): GameResource
    {
        $game = Game::query()
            ->with([
                'category:id,name',
                'tags:id,name',
                'requirements',
                'media',
            ])
            ->findOrFail($id);

            $game->setAttribute(
                'languages',
                DB::table('game_languages')
                    ->where('game_id', $game->id)
                    ->orderBy('language')
                    ->pluck('language')
                    ->values()
                    ->all()
            );

            $game->setAttribute(
                'platforms',
                DB::table('game_platforms')
                    ->where('game_id', $game->id)
                    ->orderBy('platform')
                    ->pluck('platform')
                    ->values()
                    ->all()
            );

            return new GameResource($game);
    }
}
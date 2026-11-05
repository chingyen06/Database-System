<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GameResource;
use App\Models\Game;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GameController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validdated = $request->validate([
            'page' => 'sometimes|integer|min:1',
            'per_page' => 'sometimes|integer|min:1|max:100',
        ]);

        $perPage = $validdated['per_page'] ?? 10;

        $sort = $request->input('sort', 'latest');

        [$sortColumn, $sortDirection] = match ($sort){
            'price_asc' => ['price', 'asc'],
            'price_desc' => ['price', 'desc'],
            'latest' => ['publish_at', 'desc'],
            'oldest' => ['publish_at', 'asc'],
            'popular' => ['sell_num', 'desc'],
            default => ['publish_at', 'desc'],
        };

        $games = Game::query()
            ->with([
                'category:id,name',
                'tags:id,name',
                'media',
            ])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->input('search');
                $query->where('name', 'ILIKE', "%{$search}%");
            })
            ->when($request->filled('category_id'), function ($query) use ($request) {
                $query->where('category_id', $request->input('category_id'));
            })
            ->when($request->filled('tag_id'), function ($query) use ($request) {
                $tagId = $request->input('tag_id');
                $query->whereHas('tags', function ($tagQuery) use ($tagId) {
                    $tagQuery->where('tags.id', $tagId);
                });
            })
            ->orderBy($sortColumn, $sortDirection)
            ->orderBy('id', 'asc')
            ->paginate($perPage, [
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
            ])
            ->withQueryString();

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
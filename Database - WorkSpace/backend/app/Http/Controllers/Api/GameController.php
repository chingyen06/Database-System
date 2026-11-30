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
        if($request->has('exclude_free')){
            $request->merge([
                'exclude_free' =>filter_var(
                    $request->query('exclude_free'),
                    FILTER_VALIDATE_BOOLEAN,
                    FILTER_NULL_ON_FAILURE
                ),
            ]);
        }

        $validated = $request->validate([
            'page' => 'sometimes|integer|min:1',
            'per_page' => 'sometimes|integer|min:1|max:100',
            'min_price' => 'sometimes|numeric|min:0',
            'max_price' => 'sometimes|numeric|min:0|gte:min_price',
            'exclude_free' => 'sometimes|boolean',
            'language' => 'sometimes|string|max:100',
            'platform' => 'sometimes|string|max:100',
            'search' => 'sometimes|string|max:255',
            'category_id' => 'sometimes|integer|min:1',
            'tag_id' => 'sometimes|integer|min:1',
            'release' => 'sometimes|in:upcoming',
            'sort' => 'sometimes|in:latest,oldest,price_asc,price_desc,popular',
            'merchant_id' => 'sometimes|integer|min:1|exists:merchants,id',
        ]);

        $perPage = $validated['per_page'] ?? 10;

        $upcoming = ($validated['release'] ?? null) === 'upcoming';
        $sort = $validated['sort'] ?? ($upcoming ? 'oldest' : 'latest');

        [$sortColumn, $sortDirection] = match ($sort){
            'price_asc' => ['price', 'asc'],
            'price_desc' => ['price', 'desc'],
            'latest' => ['publish_at', 'desc'],
            'oldest' => ['publish_at', 'asc'],
            'popular' => ['order_items_count', 'desc'],
            default => ['publish_at', 'desc'],
        };

        $games = ($upcoming ? Game::upcoming() : Game::inStore())
            ->select([
                'id',
                'category_id',
                'merchant_id',
                'name',
                'description',
                'publish_at',
                'is_listed',
                'version',
                'price',
                'age_rate',
                'last_update',
            ])
            ->withCount('orderItems')
            ->with([
                'category:id,name',
                'tags:id,name',
                'media',
                'merchant:id,name',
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
            ->when(isset($validated['min_price']), function ($query) use ($validated) {
                $query->where('price', '>=', $validated['min_price']);
            })
            ->when(isset($validated['max_price']), function ($query) use ($validated) {
                $query->where('price', '<=', $validated['max_price']);
            })
            ->when($validated['exclude_free'] ?? false, function ($query){
                $query->where('price', '>', 0);
            })
            ->when($request->filled('language'), function ($query) use ($request) {
                $language = $request->input('language');
                
                $query->whereExists(function ($subquery) use ($language){
                    $subquery->selectRaw('1')
                        ->from('game_languages')
                        ->whereColumn('game_languages.game_id', 'games.id')
                        ->where('game_languages.language', $language);
                });
            })
            ->when($request->filled('platform'), function ($query) use ($request){
                $platform = $request->input('platform');

                $query->whereExists(function ($subquery) use ($platform){
                    $subquery->selectRaw('1')
                        ->from('game_platforms')
                        ->whereColumn('game_platforms.game_id', 'games.id')
                        ->where('game_platforms.platform', $platform);
                });
            })
            ->when(isset($validated['merchant_id']), function($query) use ($validated){
                $query->where('merchant_id', $validated['merchant_id']);
            })
            ->orderBy($sortColumn, $sortDirection)
            ->orderBy('id', 'asc')
            ->paginate($perPage)
            ->withQueryString();

        return GameResource::collection($games);
    }

    public function rankings(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'days' => 'sometimes|in:7,30,365',
            'page' => 'sometimes|integer|min:1',
            'per_page' => 'sometimes|integer|min:1|max:100',
        ]);

        $now = now();
        $sales = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.datetime', '<=', $now)
            ->selectRaw('order_items.game_id, count(*) as sales_count')
            ->groupBy('order_items.game_id');

        if (isset($validated['days'])) {
            $sales->where('orders.datetime', '>=', $now->copy()->subDays((int) $validated['days']));
        }

        $rankings = Game::inStore()
            ->joinSub($sales, 'sales', 'sales.game_id', '=', 'games.id')
            ->orderByDesc('sales.sales_count')
            ->orderBy('games.id')
            ->paginate($validated['per_page'] ?? 20, ['games.id', 'games.name', 'sales.sales_count'])
            ->withQueryString()
            ->through(fn (Game $game): array => [
                'id' => $game->id,
                'name' => $game->name,
                'sales_count' => (int) $game->sales_count,
            ]);

        return JsonResource::collection($rankings);
    }

    public function show(int $id): GameResource
    {
        $game = Game::query()
            ->withCount('orderItems')
            ->with([
                'category:id,name',
                'tags:id,name',
                'requirements',
                'media',
                'merchant:id,name',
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

    public function featured(): AnonymousResourceCollection
    {
        $games = Game::query()
            ->inStore()
            ->select([
                'id',
                'category_id',
                'name',
                'description',
                'publish_at',
                'is_listed',
                'version',
                'price',
                'age_rate',
                'last_update',
                'merchant_id',
            ])
            ->withCount('orderItems')
            ->with([
                'category:id,name',
                'tags:id,name',
                'media',
                'merchant:id,name',
            ])
            ->orderByDesc('order_items_count')
            ->orderBy('id')
            ->limit(5)
            ->get();

        return GameResource::collection($games);
    }
}

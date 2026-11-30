<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GameResource;
use App\Models\Game;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class RecommendationController extends Controller
{
    private const LIMIT = 12;

    private const PREFERENCE_LIMIT = 5;

    public function index(Request $request): AnonymousResourceCollection
    {
        $owned = $this->ownedGames($request);

        $categories = $this->categoryCounts($owned);
        $tags = $this->tagCounts($owned);

        $tagMatches = DB::table('game_tag')
            ->joinSub($tags, 'owned_tags', 'owned_tags.tag_id', '=', 'game_tag.tag_id')
            ->selectRaw('game_tag.game_id, sum(owned_tags.matches) as matches')
            ->groupBy('game_tag.game_id');

        $games = $this->storeGames()
            ->whereNotIn('games.id', $owned)
            ->leftJoinSub($categories, 'preferred_categories', 'preferred_categories.category_id', '=', 'games.category_id')
            ->leftJoinSub($tagMatches, 'matching_tags', 'matching_tags.game_id', '=', 'games.id')
            ->where(function (Builder $query): void {
                $query->whereNotNull('preferred_categories.matches')->orWhereNotNull('matching_tags.matches');
            })
            ->orderByRaw('coalesce(preferred_categories.matches, 0) + coalesce(matching_tags.matches, 0) desc')
            ->orderBy('games.id')
            ->limit(self::LIMIT)
            ->get();

        return GameResource::collection($games);
    }

    public function preferences(Request $request): JsonResponse
    {
        $owned = $this->ownedGames($request);

        $categories = DB::table('categories')
            ->joinSub($this->categoryCounts($owned), 'counts', 'counts.category_id', '=', 'categories.id')
            ->orderByDesc('counts.matches')->orderBy('categories.id')->limit(self::PREFERENCE_LIMIT)
            ->get(['categories.id', 'categories.name', 'counts.matches as game_count']);

        $tags = DB::table('tags')
            ->joinSub($this->tagCounts($owned), 'counts', 'counts.tag_id', '=', 'tags.id')
            ->orderByDesc('counts.matches')->orderBy('tags.id')->limit(self::PREFERENCE_LIMIT)
            ->get(['tags.id', 'tags.name', 'counts.matches as game_count']);

        return response()->json(['data' => ['categories' => $categories, 'tags' => $tags]]);
    }

    public function friends(Request $request): AnonymousResourceCollection
    {
        $friends = DB::table('friend as sent')
            ->join('friend as received', function (JoinClause $join): void {
                $join->on('received.requester_id', '=', 'sent.receiver_id')
                    ->on('received.receiver_id', '=', 'sent.requester_id');
            })
            ->where('sent.requester_id', $this->playerId($request))
            ->select('sent.receiver_id');

        $counts = DB::table('library_game')->whereIn('player_id', $friends)
            ->selectRaw('game_id, count(*) as friend_count')->groupBy('game_id');

        $games = $this->storeGames()
            ->joinSub($counts, 'friend_ownership', 'friend_ownership.game_id', '=', 'games.id')
            ->addSelect('friend_ownership.friend_count')
            ->orderByDesc('friend_ownership.friend_count')
            ->orderBy('games.id')
            ->limit(self::LIMIT)
            ->get();

        return GameResource::collection($games);
    }

    private function ownedGames(Request $request): QueryBuilder
    {
        return DB::table('library_game')->where('player_id', $this->playerId($request))->select('game_id');
    }

    private function categoryCounts(QueryBuilder $owned): QueryBuilder
    {
        return DB::table('games')->whereIn('id', clone $owned)
            ->selectRaw('category_id, count(*) as matches')->groupBy('category_id');
    }

    private function tagCounts(QueryBuilder $owned): QueryBuilder
    {
        return DB::table('game_tag')->whereIn('game_id', clone $owned)
            ->selectRaw('tag_id, count(*) as matches')->groupBy('tag_id');
    }

    private function storeGames(): Builder
    {
        return Game::inStore()->select('games.*')->withCount('orderItems')
            ->with(['category:id,name', 'tags:id,name', 'media', 'merchant:id,name']);
    }

    private function playerId(Request $request): int
    {
        $user = $request->user();
        abort_unless($user->player()->exists(), 403, '請先登入玩家帳號。');

        return (int) $user->id;
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GameResource;
use App\Models\Game;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class RecommendationController extends Controller
{
    private const LIMIT = 12;

    public function index(Request $request): AnonymousResourceCollection
    {
        $owned = DB::table('library_game')->where('player_id', $this->playerId($request))->select('game_id');

        $categories = DB::table('games')->whereIn('id', clone $owned)
            ->selectRaw('category_id, count(*) as matches')->groupBy('category_id');

        $tags = DB::table('game_tag')->whereIn('game_id', clone $owned)
            ->selectRaw('tag_id, count(*) as matches')->groupBy('tag_id');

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

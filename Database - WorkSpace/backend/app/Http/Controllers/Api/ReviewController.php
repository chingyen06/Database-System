<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Models\Game;
use App\Models\Player;
use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ReviewController extends Controller
{
    public function index(Request $request, Game $game): AnonymousResourceCollection
    {
        return $this->paginate($request, $game->reviews()->getQuery());
    }

    public function latest(Request $request): AnonymousResourceCollection
    {
        return $this->paginate($request, Review::query()->with('game:id,name'));
    }

    public function mine(Request $request): AnonymousResourceCollection
    {
        $reviews = $this->currentPlayer($request)->reviews()->getQuery()->with('game:id,name');

        return $this->paginate($request, $reviews);
    }

    private function paginate(Request $request, Builder $query): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $reviews = $query->with('player:user_id,name')
            ->orderByDesc('datetime')
            ->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return ReviewResource::collection($reviews);
    }

    public function store(Request $request, Game $game): JsonResponse
    {
        $player = $this->currentPlayer($request);
        $validated = $this->validateContent($request);
        $library = $player->library;

        $ownGame = $library !== null && $library->games()
            ->where('games.id', $game->id)
            ->exists();

        if(!$ownGame){
            return response()->json([
                'message' => '需擁有此遊戲才能發布評論',
            ], 403);
        }

        $alreadyReviewed = $player->reviews()
            ->where('game_id', $game->id)
            ->exists();

        if($alreadyReviewed){
            return response()->json([
                'message' => '你已評論過此遊戲，請直接修改原有評論',
            ], 409);
        }

        try{
            $review = $player->reviews()->create([
                'game_id' => $game->id,
                'content' => $validated['content'],
                'datetime' =>now(),
            ]);
        }catch(UniqueConstraintViolationException $exception){
            return response()->json([
                'message' => '你已評論過此遊戲，請直接修改原有評論',
            ], 409);
        }

        $review->load('player');

        return (new ReviewResource($review))
            ->response()->setStatusCode(201);
    }

    public function update(Request $request, Review $review): ReviewResource
    {
        $player = $this->currentPlayer($request);

        abort_unless(
            (int) $review->player_id === (int) $player->user_id, 403, '你只能修改自己的評論'
        );

        $validated = $this->validateContent($request);

        $review->update(['content' => $validated['content'],]);

        $review->load('player');

        return new ReviewResource($review);
    }

    public function destroy(Request $request, Review $review): Response
    {
        $player = $this->currentPlayer($request);

        abort_unless(
            (int) $review->player_id === (int) $player->user_id, 403, '你只能刪除自己的評論'
        );

        $review->delete();

        return response()->noContent();
    }

    private function currentPlayer(Request $request): Player
    {
        $player = Player::query()
            ->where('user_id', $request->user()->getAuthIdentifier())
            ->first();

        abort_unless($player !== null, 403, '此帳號沒有玩家身分');

        return $player;
    }

    private function validateContent(Request $request): array
    {
        if (is_string($request->input('content'))) {
            $request->merge([
                'content' => trim ($request->input('content')),
            ]);
        }

        return $request->validate([
            'content' => ['required', 'string', 'max:2000'],
        ],[
            'content.required' => '請輸入內容',
            'content.string' => '評論內容得是文字',
            'content.max' => '內容不得超過2000字',
        ]);
    } 
}

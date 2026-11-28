<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CartResource;
use App\Http\Resources\OrderResource;
use App\Models\Cart;
use App\Models\Game;
use App\Models\Library;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    public function show(Request $request): CartResource|JsonResponse
    {
        $user = $request->user();
        abort_unless($user->player()->exists(), 401);

        try {
            $cart = Cart::query()->find($user->id);
            if ($cart !== null) {
                return new CartResource($cart, $user->wallet);
            }
        } catch (QueryException $exception) {
            if ($exception->getCode() !== '42703' || ! str_contains($exception->getSql(), '"cart_game"."player_id"')) {
                throw $exception;
            }

            report($exception);
        }

        return response()->json([
            'code' => 'cart_schema_update_required',
            'message' => '購物車資料庫需要更新，請先執行資料庫遷移，再重新載入。',
        ], 503);
    }

    public function store(Request $request, int $gameId): CartResource
    {
        $playerId = $request->user()->id;

        return DB::transaction(function () use ($request, $playerId, $gameId) {
            $cart = Cart::query()->lockForUpdate()->findOrFail($playerId);
            $game = Game::query()->sharedLock()->findOrFail($gameId);
            abort_unless($game->storeStatus() === 'listed', 409, '這款遊戲目前無法購買。');

            abort_if(
                DB::table('library_game')->where('player_id', $playerId)->where('game_id', $gameId)->exists(),
                409,
                '這款遊戲已在遊戲庫中。'
            );

            $cart->games()->syncWithoutDetaching([$gameId]);

            return new CartResource($cart, $request->user()->wallet);
        }, 3);
    }

    public function destroy(Request $request, int $gameId): CartResource
    {
        return DB::transaction(function () use ($request, $gameId) {
            $cart = Cart::query()->lockForUpdate()->findOrFail($request->user()->id);
            $cart->games()->detach($gameId);

            return new CartResource($cart, $request->user()->wallet);
        }, 3);
    }

    public function checkout(Request $request): OrderResource
    {
        $validated = $request->validate([
            'games' => 'required|array|list|min:1',
            'games.*' => 'required|array:id,price',
            'games.*.id' => 'required|integer|min:1|distinct',
            'games.*.price' => ['required', 'string', 'regex:/^\d{1,10}\.\d{2}$/D'],
        ]);
        $expectedPrices = array_column($validated['games'], 'price', 'id');
        ksort($expectedPrices, SORT_NUMERIC);

        return DB::transaction(function () use ($request, $expectedPrices) {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $cart = Cart::query()->lockForUpdate()->findOrFail($user->id);
            $games = $cart->games()->orderBy('games.id')->sharedLock()->get();
            abort_if(
                $games->contains(fn (Game $game) => $game->storeStatus() !== 'listed'),
                409,
                '購物車包含目前無法購買的遊戲，請移除後再結帳。'
            );
            $gameIds = $games->modelKeys();
            abort_if(
                $games->pluck('price', 'id')->all() !== $expectedPrices,
                409,
                '購物車或價格已變更，請確認後再結帳。'
            );

            $total = $games->reduce(fn ($total, Game $game) => bcadd($total, $game->price, 2), '0.00');
            $library = Library::query()->lockForUpdate()->findOrFail($user->id);
            abort_if($library->games()->whereKey($gameIds)->exists(), 409, '購物車包含已擁有的遊戲，請移除後再結帳。');
            abort_if(bccomp($user->wallet, $total, 2) < 0, 422, '錢包餘額不足。');

            $order = Order::create(['player_id' => $user->id, 'datetime' => now()]);
            $order->orderItems()->createMany($games->values()->map(
                fn (Game $game, int $index) => ['id' => $index + 1, 'game_id' => $game->id]
            )->all());
            $user->update(['wallet' => bcsub($user->wallet, $total, 2)]);
            $library->games()->attach($gameIds);
            $cart->games()->detach($gameIds);
            $user->operateRecords()->create(['log' => "完成結帳，訂單 #{$order->id}。"]);

            return new OrderResource($order->load('orderItems.game'));
        }, 3);
    }
}

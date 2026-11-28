<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Friend;
use App\Models\Player;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FriendController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $playerId = $this->playerId($request);
        $relations = Friend::query()
            ->where('requester_id', $playerId)
            ->orWhere('receiver_id', $playerId)
            ->with(['requester:user_id,name', 'receiver:user_id,name'])
            ->get();

        $sent = $relations->where('requester_id', $playerId)->keyBy('receiver_id');
        $received = $relations->where('receiver_id', $playerId)->keyBy('requester_id');

        return response()->json(['data' => [
            'friends' => $sent->intersectByKeys($received)->pluck('receiver'),
            'incoming' => $received->diffKeys($sent)->pluck('requester'),
            'outgoing' => $sent->diffKeys($received)->pluck('receiver'),
        ]]);
    }

    public function store(Request $request, int $id): JsonResponse
    {
        return $this->change($request, $id, function (int $playerId, int $otherId): void {
            $sentBy = Friend::query()->between($playerId, $otherId)->pluck('requester_id');
            if ($sentBy->contains($playerId)) {
                return;
            }

            abort_if($sentBy->contains($otherId), 409, '對方已邀請你，請到收到的邀請中接受。');

            Friend::query()->insert(['requester_id' => $playerId, 'receiver_id' => $otherId]);
        });
    }

    public function accept(Request $request, int $id): JsonResponse
    {
        return $this->change($request, $id, function (int $playerId, int $otherId): void {
            $incoming = Friend::query()->where('requester_id', $otherId)->where('receiver_id', $playerId);
            abort_unless($incoming->exists(), 409, '目前沒有可接受的好友邀請。');

            Friend::query()->insertOrIgnore(['requester_id' => $playerId, 'receiver_id' => $otherId]);
        });
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        return $this->change($request, $id, function (int $playerId, int $otherId): void {
            Friend::query()->between($playerId, $otherId)->delete();
        });
    }

    private function change(Request $request, int $otherId, Closure $change): JsonResponse
    {
        $playerId = $this->playerId($request);
        abort_if($playerId === $otherId, 422, '無法對自己執行好友操作。');

        DB::transaction(function () use ($playerId, $otherId, $change): void {
            // Lock both players in the same order, including when no invitation row exists.
            $players = Player::query()->whereKey([$playerId, $otherId])
                ->orderBy('user_id')->lockForUpdate()->get(['user_id']);
            abort_unless($players->count() === 2, 404, '找不到這位玩家。');

            $change($playerId, $otherId);
        }, 3);

        return response()->json(['data' => null]);
    }

    private function playerId(Request $request): int
    {
        abort_unless($request->user()->player()->exists(), 403, '請先登入玩家帳號。');

        return (int) $request->user()->id;
    }
}

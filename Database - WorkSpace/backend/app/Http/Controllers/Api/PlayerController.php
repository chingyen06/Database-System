<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlayerResource;
use App\Models\Player;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PlayerController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'page' => 'sometimes|integer|min:1',
            'per_page' => 'sometimes|integer|min:1|max:100',
        ]);

        $perPage = $validated['per_page'] ?? 10;

        $players = Player::query()
            ->orderBy('user_id', 'asc')
            ->paginate($perPage)
            ->withQueryString();

        return PlayerResource::collection($players);
    }

    public function show(int $id): PlayerResource
    {
       
        $player = Player::query()
            ->where('user_id', $id)
            ->firstOrFail();

        return new PlayerResource($player);
    }
}

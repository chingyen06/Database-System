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
            'search' => 'sometimes|string|max:255',
        ]);

        $perPage = $validated['per_page'] ?? 10;

        $players = Player::query()
            ->when(isset($validated['search']), function ($query) use ($validated){
                $query->where(
                    'name',
                    'ILIKE',
                    '%' . $validated['search'] . '%'
                );
            })
            ->orderBy('user_id', 'asc')
            ->paginate($perPage)
            ->withQueryString();

        return PlayerResource::collection($players);
    }

    public function show(int $id): PlayerResource
    {
       
        $player = Player::query()
            ->findOrFail($id);

        return new PlayerResource($player);
    }
}

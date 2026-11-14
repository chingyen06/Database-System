<?php

namespace App\Http\Resources;

use App\Models\Cart;
use App\Models\Game;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
{
    public function __construct(Cart $cart, private string $wallet)
    {
        parent::__construct($cart->load(['games' => fn ($query) => $query->orderBy('games.id'), 'games.media']));
    }

    public function toArray(Request $request): array
    {
        return [
            'player_id' => $this->player_id,
            'wallet' => $this->wallet,
            'total' => $this->games->reduce(fn ($total, Game $game) => bcadd($total, $game->price, 2), '0.00'),
            'games' => $this->games->map(fn (Game $game) => [
                'id' => $game->id,
                'name' => $game->name,
                'price' => $game->price,
                'media' => $game->media,
            ]),
        ];
    }
}

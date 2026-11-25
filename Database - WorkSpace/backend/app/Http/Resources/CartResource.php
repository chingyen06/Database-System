<?php

namespace App\Http\Resources;

use App\Models\Cart;
use App\Models\Game;
use Brick\Math\BigDecimal;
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
            'total' => (string) BigDecimal::sum('0.00', ...$this->games->pluck('price')->all()),
            'games' => $this->games->map(fn (Game $game) => [
                'id' => $game->id,
                'name' => $game->name,
                'price' => $game->price,
                'store_status' => $game->storeStatus(),
                'media' => $game->media,
            ]),
        ];
    }
}

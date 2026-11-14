<?php

namespace App\Http\Resources;

use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'player_id' => $this->player_id,
            'datetime' => $this->datetime,
            'items' => $this->orderItems->sortBy('id')->values()->map(fn (OrderItem $item) => [
                'id' => $item->id,
                'game_id' => $item->game_id,
                'name' => $item->game->name,
            ]),
        ];
    }
}

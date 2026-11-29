<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'game_id' => $this->game_id,
            'game' => $this->whenLoaded('game', fn (): array => [
                'id' => $this->game->id,
                'name' => $this->game->name,
            ]),
            'player' => $this->whenLoaded('player', function(){
                return [
                    'user_id' => $this->player->user_id,
                    'name' => $this->player->name,
                ];
            }),
            'content' => $this->content,
            'datetime' => $this->datetime?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GameResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return[
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'publish_at' => $this->publish_at,
            'is_listed' => $this->is_listed,
            'store_status' => $this->storeStatus(),
            'sell_num' => (int) $this->order_items_count,
            'friend_count' => $this->whenHas('friend_count', fn (): int => (int) $this->friend_count),
            'version' => $this->version,
            'price' => $this->price,
            'age_rate' => $this->age_rate,
            'last_update' => $this->last_update,

            'category' => $this->whenLoaded('category', function (){
                return [
                    'id' => $this->category->id,
                    'name' => $this->category->name,
                ];
            }),

            'tags' => $this->whenLoaded('tags', function(){
                return $this->tags->map(function ($tag){
                    return[
                        'id' => $tag->id,
                        'name' => $tag->name,
                    ];
                })->values();
            }),
            'requirements' => $this->whenLoaded('requirements'),
            'media' => $this->whenLoaded('media'),
            'languages' => $this->when(isset($this->languages), $this->languages),
            'platforms' => $this->when(isset($this->platforms), $this->platforms),
            'merchant' => $this->whenLoaded('merchant', fn() => $this->merchant
                ? [
                    'id' => $this->merchant->id,
                    'name' => $this->merchant->name,
                ]
                : null
            ),
        ];
    }
}

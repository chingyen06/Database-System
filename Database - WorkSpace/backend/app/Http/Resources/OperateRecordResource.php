<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OperateRecordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'datetime' => $this->datetime,
            'log' => $this->log,
            'report_id' => $this->report_id,
            'viewers' => $this->whenLoaded('viewers', fn () => $this->viewers->map(fn ($admin) => [
                'admin_id' => $admin->user_id,
                'name' => $admin->name,
                'viewed_at' => $admin->pivot->viewed_at,
            ])),
        ];
    }
}

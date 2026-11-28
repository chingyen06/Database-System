<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'datetime' => $this->datetime,
            'updated_at' => $this->updated_at,
            'status' => $this->status,
            'reporter_role' => $this->reporter->role,
            'content' => $this->content,
            'result' => $this->result,
            'handlers' => $this->whenLoaded('admin', fn () => $this->admin->map(fn ($admin) => $admin->only(['user_id', 'name']))),
            'activity' => $this->whenLoaded('activity', fn () => $this->activity->map(fn ($record) => [
                'id' => $record->id,
                'datetime' => $record->datetime,
                'admin_id' => $record->user_id,
                'log' => $record->log,
            ])),
        ];
    }
}

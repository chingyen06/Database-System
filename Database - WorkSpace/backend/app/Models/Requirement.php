<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Requirement extends Model
{
    protected $fillable = [
        'game_id',
        'requirement_id',
        'type',
        'os',
        'cpu',
        'ram',
        'gpu',
        'storage',
        'others',
    ];

    protected $casts = [
        'others' => 'array',
    ];

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }
}

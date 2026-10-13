<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Media extends Model
{
    protected $fillable = [
        'game_id',
        'type',
        'url',
    ];

    public function game(){
        return $this->belongsTo(Game::class);
    }
}

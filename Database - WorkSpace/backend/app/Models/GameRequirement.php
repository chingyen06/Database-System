<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameRequirement extends Model
{
    protected $fillable = [
        'game_id',
        'type',
        'os',
        'cpu',
        'memory',
        'gpu',
        'storage',
        'directx',
        'additional_notes',
    ];

    public function game(){
        return $this->belongsTo(Game::class);
    }
}

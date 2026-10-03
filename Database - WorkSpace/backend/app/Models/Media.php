<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    protected $fillable = [
        'type',
        'url',
        'title',
        'alt_text',
    ];

    public function game(){
        return $this->belongsToMany(Game::class, 'game_media') -> withPivot([
            'sort_order',
            'is_primary',
        ]);
    }
}

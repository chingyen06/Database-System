<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Library extends Model
{
    protected $primaryKey = 'player_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'player_id',
    ];

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_id', 'user_id');
    }

    public function games(): BelongsToMany
    {
        return $this->belongsToMany(
            Game::class,
            'library_game',
            'player_id',
            'game_id',
            'player_id',
            'id'
        );
    }
}
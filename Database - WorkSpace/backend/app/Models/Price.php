<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Price extends Model
{
    protected $fillable = [
        'amount',
        'currency',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function game()
    {
        return $this->belongsToMany(Game::class, 'game_prices') -> withPivot([
            'is_active',
            'starts_at',
            'ends_at',
        ]);
    }
}

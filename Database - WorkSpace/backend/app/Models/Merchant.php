<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Merchant extends Model
{
    protected $fillable = [
        'name',
        'description',
        'region',
        'found_date',
    ];

    protected $casts = [
        'found_date' => 'date',
    ];

    public function games(): HasMany
    {
        return $this->hasMany(Game::class, 'merchant_id');
    }
}

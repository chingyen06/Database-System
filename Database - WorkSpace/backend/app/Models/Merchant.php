<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
        'manager_id' => 'integer',
    ];

    public function manager(): BelongsTo
    {
        return $this->belongsTo(MerchantMember::class, 'manager_id', 'user_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(MerchantMember::class, 'merchant_id');
    }

    public function games(): HasMany
    {
        return $this->hasMany(Game::class, 'merchant_id');
    }
}

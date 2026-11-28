<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reporter extends Model
{
    protected $fillable = [
        'player_id',
        'merchant_member_id',
    ];

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_id', 'user_id');
    }

    public function merchantMember(): BelongsTo
    {
        return $this->belongsTo(MerchantMember::class, 'merchant_member_id', 'user_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function getRoleAttribute(): string
    {
        return $this->player_id !== null ? 'player' : 'merchant_member';
    }
}

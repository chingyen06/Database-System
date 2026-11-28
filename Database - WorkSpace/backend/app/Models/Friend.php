<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Friend extends Model
{
    protected $table = 'friend';

    public $incrementing = false;

    public $timestamps = false;

    public function scopeBetween(Builder $query, int $first, int $second): Builder
    {
        return $query->whereIn('requester_id', [$first, $second])
            ->whereIn('receiver_id', [$first, $second]);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'requester_id', 'user_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'receiver_id', 'user_id');
    }
}

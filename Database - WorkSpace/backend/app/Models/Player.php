<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Player extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'user_id',
        'name',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function library(): HasOne
    {
        return $this->hasOne(Library::class, 'player_id', 'user_id');
    }

    public function sentFriendships(): HasMany
    {
        return $this->hasMany(Friend::class, 'requester_id', 'user_id');
    }

    public function receivedFriendships(): HasMany
    {
        return $this->hasMany(Friend::class, 'receiver_id', 'user_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'player_id', 'user_id');
    }
}
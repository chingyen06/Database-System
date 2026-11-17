<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Game extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'description',
        'publish_at',
        'version',
        'price',
        'age_rate',
        'last_update',
        'developer_id',
        'publisher_id',
        'seller_id',
    ];

    protected $casts = [
        'publish_at' => 'datetime',
        'last_update' => 'datetime',
        'price' => 'decimal:2',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(
            Tag::class,
            'game_tag',
            'game_id',
            'tag_id'
        );
    }

    public function getSellNumAttribute(): int
    {
        return (int) ($this->attributes['order_items_count'] ?? 0);
    }

    public function libraries(): BelongsToMany
    {
        return $this->belongsToMany(
            Library::class,
            'library_game', 
            'game_id', 
            'player_id', 
            'id', 
            'player_id' 
        );
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(Requirement::class, 'game_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(Media::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'game_id');
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class, 'merchant_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'game_id', 'id');
    }
}

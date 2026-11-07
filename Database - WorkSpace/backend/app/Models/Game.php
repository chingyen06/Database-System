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
        'sell_num',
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
        'sell_num' => 'integer',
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

    public function requirements(): HasMany
    {
        return $this->hasMany(Requirement::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(Media::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'game_id', 'id');
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class, 'merchant_id');
    }
}

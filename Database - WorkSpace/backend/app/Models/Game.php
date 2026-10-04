<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Game extends Model
{
    protected $fillable = [
        'name',
        'description',
        'release_date',
        'status',
    ];

    protected $casts = [
        'release_date' => 'date',
    ];

    public function categories(){
        return $this->belongsToMany(Category::class, 'game_categories');
    }

    public function tags(){
        return $this->belongsToMany(Tag::class, 'game_tags');
    }

    public function merchants(){
        return $this->belongsToMany(Merchant::class, 'games_merchants');
    }

    public function requirements(){
        return $this->hasMany(GameRequirement::class);
    }

    public function languages(){
        return $this->belongsToMany(Language::class, 'game_languages')->withPivot([
            'interface_supported',
            'subtitle_supported',
            'audio_supported',
        ]);
    }

    public function platforms(){
        return $this->belongsToMany(Platform::class, 'game_platforms');
    }

    public function media(){
        return $this->belongsToMany(Media::class, 'game_media')->withPivot([
            'sort_order',
            'is_primary',
        ]);
    }

    public function prices()
    {
        return $this->belongsToMany(Price::class, 'game_prices')->withPivot([
            'is_active',
            'starts_at',
            'ends_at',
        ]);
    }
}

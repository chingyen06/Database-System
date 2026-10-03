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
}

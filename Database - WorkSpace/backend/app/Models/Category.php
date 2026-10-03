<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = [
        'name',
        'description',
    ];

    public function games(){
        return $this->belongsToMany(Game::class, 'game_categories');
    }
}

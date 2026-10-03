<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Language extends Model
{
    protected $fillable = [
        'name',
        'code',
    ];

    public function games(){
        return $this->belongsToMany(Game::class, 'game_languages')->withPivot([
            'interface_supported',
            'subtitles_supported',
            'audio_supported',
        ]);
    }
}

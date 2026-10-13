<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Merchant extends Model
{
    protected $fillable = [
        'name',
        'description',
        'region',
        'found_date',
        'bank_account',
    ];

    protected $cast = [
        'found_date' => 'date',
    ];

    public function games(): HasMany
    {
        return $this->hasMany(MerchantMember::class);
    }
}

<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'email',
        'wallet',
        'password',
        'register_date',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'wallet' => 'decimal:2',
            'password' => 'hashed',
            'register_date' => 'datetime',
        ];
    }

    public function player(): HasOne
    {
        return $this->hasOne(Player::class, 'user_id', 'id');
    }

    public function admin(): HasOne
    {
        return $this->hasOne(Admin::class, 'user_id', 'id');
    }

    public function merchant_member(): HasOne
    {
        return $this->hasOne(Merchant_member::class, 'user_id', 'id');
    }
}

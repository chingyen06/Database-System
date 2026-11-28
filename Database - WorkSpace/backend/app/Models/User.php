<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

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

    public function merchantMember(): HasOne
    {
        return $this->hasOne(MerchantMember::class, 'user_id', 'id');
    }

    public function operateRecords(): HasMany
    {
        return $this->hasMany(OperateRecord::class);
    }
}

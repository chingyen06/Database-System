<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    protected $fillable = [
        'player_id',
        'merchant_member_id',
        'datetime',
        'status',
        'result',
        'content',
    ];

    protected $cast = [
        'datetime' => 'datetime',
    ];

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_id', 'user_id');
    }

    public function merchantMember(): BelongsTo
    {
        return $this->belongsTo(
            MerchantMember::class,
            'merchant_member_id',
            'user_id'
        );
    }

    public function getReporterAttribute()
    {
        return match ($this->reporter_role)
        {
            'player' => $this->player,
            'merchant_member' => $this->merchantMember,
            default => null,
        };
    }

    public function admin(): BelongsToMany
    {
        return $this->belongsToMany(
            Admin::class,
            'admin_report',
            'report_id',
            'admin_id',
            'id',
            'user_id'
        );
    }
}
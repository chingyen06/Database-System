<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class OperateRecord extends Model
{
    protected $fillable = [
        'user_id',
        'report_id',
        'datetime',
        'log',
    ];

    protected $casts = [
        'datetime' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function admin(): BelongsToMany
    {
        return $this->belongsToMany(
            Admin::class,
            'admin_operate_record',
            'operate_record_id',
            'admin_id',
            'id',
            'user_id'
        );
    }
}

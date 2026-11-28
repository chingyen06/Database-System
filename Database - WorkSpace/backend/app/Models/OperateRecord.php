<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;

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

    public function viewers(): BelongsToMany
    {
        return $this->belongsToMany(
            Admin::class,
            'admin_operate_record',
            'operate_record_id',
            'admin_id',
            'id',
            'user_id'
        )->withPivot('viewed_at')->wherePivotNotNull('viewed_at');
    }

    public static function recordViews(int $adminId, array $recordIds): void
    {
        sort($recordIds, SORT_NUMERIC);
        $viewedAt = now();

        DB::table('admin_operate_record')->upsert(
            array_map(fn (int $recordId) => [
                'admin_id' => $adminId,
                'operate_record_id' => $recordId,
                'viewed_at' => $viewedAt,
            ], $recordIds),
            ['admin_id', 'operate_record_id'],
            ['viewed_at' => DB::raw('GREATEST(admin_operate_record.viewed_at, excluded.viewed_at)')]
        );
    }
}

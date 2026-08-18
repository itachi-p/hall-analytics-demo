<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ポイント増減履歴。
 *
 * 【法人スコープ】ポイントは store_id を持たず member_id のみに紐づく。
 * 系列店舗のどこで貯めても、系列内のどの店舗でも利用できる。
 * これは店舗スコープで店舗をまたげない BallSaving（貯玉）とは
 * 非対称な設計であり、意図的な仕様である。
 */
#[Fillable(['member_id', 'type', 'amount', 'reason', 'occurred_at'])]
class PointTransaction extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'occurred_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}

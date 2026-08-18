<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 貯玉残高。
 *
 * 【店舗スコープ】貯玉は member_id + store_id の組で一意に管理され、
 * 貯めた店舗でしか引き出す(再プレイする)ことができない。
 * これは法人スコープで系列店舗横断利用できる PointTransaction（ポイント）とは
 * 非対称な設計であり、店舗をまたいだ貯玉の合算・移動は想定しない。
 */
#[Fillable(['member_id', 'store_id', 'balance'])]
class BallSaving extends Model
{
    protected function casts(): array
    {
        return [
            'balance' => 'integer',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}

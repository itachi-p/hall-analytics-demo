<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 会員。所属店舗(store_id)を持つが、これは会員登録店舗であり、
 * 貯玉の店舗スコープ制約とポイントの法人スコープの違いは
 * BallSaving / PointTransaction のdocコメントを参照。
 */
#[Fillable(['member_number', 'name', 'store_id'])]
class Member extends Model
{
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function ballSavings(): HasMany
    {
        return $this->hasMany(BallSaving::class);
    }

    public function pointTransactions(): HasMany
    {
        return $this->hasMany(PointTransaction::class);
    }

    public function replayTransactions(): HasMany
    {
        return $this->hasMany(ReplayTransaction::class);
    }
}

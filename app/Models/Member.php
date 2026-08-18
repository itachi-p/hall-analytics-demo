<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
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

    /**
     * 一覧表示用に、貯玉残高とポイント残高（内訳）を集計付きでロードする。
     *
     * 貯玉残高(ball_saving_balance)とポイントの発生/利用累計(point_earn_total/point_redeem_total)は
     * 相関サブクエリによる集計であり、それぞれ店舗スコープ・法人スコープの由来が異なる
     * （BallSaving/PointTransactionのdocコメント参照）。
     */
    public function scopeWithBalances(Builder $query): Builder
    {
        return $query
            ->with('store')
            ->withSum('ballSavings as ball_saving_balance', 'balance')
            ->withSum(['pointTransactions as point_earn_total' => fn (Builder $q) => $q->where('type', 'earn')], 'amount')
            ->withSum(['pointTransactions as point_redeem_total' => fn (Builder $q) => $q->where('type', 'redeem')], 'amount');
    }

    /** scopeWithBalances()の集計結果からポイント残高(発生-利用)を算出する。 */
    public function pointBalance(): int
    {
        return (int) ($this->point_earn_total ?? 0) - (int) ($this->point_redeem_total ?? 0);
    }
}

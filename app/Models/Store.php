<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 店舗。
 *
 * 再プレイ手数料率(replay_fee_rate)と1日あたり再プレイ上限(daily_replay_limit)は
 * ReplayService のバリデーション・計算に使う店舗固有パラメータ。
 */
#[Fillable(['name', 'replay_fee_rate', 'daily_replay_limit'])]
class Store extends Model
{
    protected function casts(): array
    {
        return [
            'replay_fee_rate' => 'float',
            'daily_replay_limit' => 'integer',
        ];
    }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    public function ballSavings(): HasMany
    {
        return $this->hasMany(BallSaving::class);
    }

    public function replayTransactions(): HasMany
    {
        return $this->hasMany(ReplayTransaction::class);
    }
}

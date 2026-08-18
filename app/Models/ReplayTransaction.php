<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 再プレイ実行履歴（要件外の補助テーブル）。
 *
 * ReplayService はDBに依存しない純粋なドメインロジックのため、
 * 「当日の再プレイ累計」を自分で集計できない。
 * この台帳は呼び出し側（コントローラ等）が当日累計を算出するための
 * 実行結果の記録先であり、ReplayService からは一切参照されない。
 */
#[Fillable(['member_id', 'store_id', 'business_date', 'requested_balls', 'fee_balls', 'paid_out_balls'])]
class ReplayTransaction extends Model
{
    protected function casts(): array
    {
        return [
            'business_date' => 'date',
            'requested_balls' => 'integer',
            'fee_balls' => 'integer',
            'paid_out_balls' => 'integer',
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

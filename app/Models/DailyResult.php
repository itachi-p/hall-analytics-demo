<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 台ごとの日次計数実績。
 *
 * 差玉・出玉率・台売上などの派生指標はここでは計算しない。
 * out_balls/safe_balls/sales_balls をプリミティブとして
 * App\Services\MachineStatsCalculator に渡して算出する。
 */
#[Fillable(['business_date', 'machine_id', 'out_balls', 'safe_balls', 'sales_balls'])]
class DailyResult extends Model
{
    protected function casts(): array
    {
        return [
            'business_date' => 'date',
            'out_balls' => 'integer',
            'safe_balls' => 'integer',
            'sales_balls' => 'integer',
        ];
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }
}

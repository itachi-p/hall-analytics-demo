<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** 遊技台。台番号(number)は店舗内で一意。 */
#[Fillable(['number', 'model_name', 'island_number', 'ball_unit_price'])]
class Machine extends Model
{
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'island_number' => 'integer',
            'ball_unit_price' => 'float',
        ];
    }

    public function dailyResults(): HasMany
    {
        return $this->hasMany(DailyResult::class);
    }

    /** 台が存在する島番号一覧（昇順）。 */
    public static function islandNumbers(): array
    {
        return static::query()
            ->select('island_number')
            ->distinct()
            ->orderBy('island_number')
            ->pluck('island_number')
            ->all();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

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

    public function scopeOnBusinessDate(Builder $query, string $businessDate): Builder
    {
        return $query->where('business_date', $businessDate);
    }

    public function scopeOnIsland(Builder $query, ?int $islandNumber): Builder
    {
        if ($islandNumber === null) {
            return $query;
        }

        return $query->whereHas('machine', fn (Builder $q) => $q->where('island_number', $islandNumber));
    }

    /**
     * データが存在する最新の営業日。データが1件もなければnull。
     *
     * max()はクエリビルダに委譲されるためEloquentのdateキャストは適用されず、
     * DBドライバが返す生の文字列（'Y-m-d'）がそのまま返る。
     */
    public static function latestBusinessDate(): ?string
    {
        return static::query()->max('business_date');
    }

    /**
     * データが存在する営業日一覧（新しい順、'Y-m-d'文字列）。
     *
     * pluck()もクエリビルダに委譲されるため生の文字列が返る。
     */
    public static function businessDates(): Collection
    {
        return static::query()
            ->select('business_date')
            ->distinct()
            ->orderByDesc('business_date')
            ->pluck('business_date');
    }
}

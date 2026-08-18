<?php

namespace App\Services\Stats;

/**
 * MachineStatsCalculator の計算結果を保持する値オブジェクト。
 *
 * Laravel/Eloquentには一切依存しない。プリミティブ型のみで構成される。
 */
final readonly class MachineDailyMetrics
{
    public function __construct(
        public int $ballDifference,
        public ?float $payoutRate,
        public int $operationVolume,
        public float $salesAmount,
    ) {
    }
}

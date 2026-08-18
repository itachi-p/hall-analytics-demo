<?php

namespace App\QueryObjects;

/** /machines 画面の1行分（機種ごとの集計）。 */
final readonly class MachineSummaryRow
{
    public function __construct(
        public string $modelName,
        public int $machineCount,
        public float $averageOutBalls,
        public ?float $averagePayoutRate,
        public int $totalBallDifference,
    ) {
    }
}

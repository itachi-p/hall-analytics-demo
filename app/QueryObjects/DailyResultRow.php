<?php

namespace App\QueryObjects;

/** /results 画面の1行分の表示データ。 */
final readonly class DailyResultRow
{
    public function __construct(
        public int $machineNumber,
        public int $islandNumber,
        public string $modelName,
        public int $outBalls,
        public int $safeBalls,
        public int $ballDifference,
        public ?float $payoutRate,
        public float $salesAmount,
    ) {
    }
}

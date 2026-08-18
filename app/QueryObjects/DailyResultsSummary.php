<?php

namespace App\QueryObjects;

use App\Services\MachineStatsCalculator;
use Illuminate\Support\Collection;

/** /results 画面の当日サマリ。 */
final readonly class DailyResultsSummary
{
    public function __construct(
        public int $totalOutBalls,
        public int $totalBallDifference,
        public ?float $overallPayoutRate,
        public int $operatingMachineCount,
    ) {
    }

    /** @param Collection<int, DailyResultRow> $rows */
    public static function fromRows(Collection $rows): self
    {
        $totalOutBalls = (int) $rows->sum('outBalls');
        $totalSafeBalls = (int) $rows->sum('safeBalls');

        return new self(
            totalOutBalls: $totalOutBalls,
            totalBallDifference: $totalOutBalls - $totalSafeBalls,
            overallPayoutRate: MachineStatsCalculator::payoutRate($totalOutBalls, $totalSafeBalls),
            operatingMachineCount: $rows->filter(fn (DailyResultRow $row) => $row->outBalls > 0)->count(),
        );
    }
}

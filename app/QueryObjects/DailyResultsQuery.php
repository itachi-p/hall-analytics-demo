<?php

namespace App\QueryObjects;

use App\Models\DailyResult;
use App\Services\MachineStatsCalculator;
use Illuminate\Support\Collection;

/**
 * /results 画面向けのクエリ。
 *
 * DBアクセス(Eloquent)とApp\Services\MachineStatsCalculator（フレームワーク非依存の計算ロジック）の
 * 橋渡しを行う。指標計算そのものはCalculatorに委譲する。
 */
final class DailyResultsQuery
{
    public function __construct(
        private readonly MachineStatsCalculator $calculator = new MachineStatsCalculator(),
    ) {
    }

    /** @return Collection<int, DailyResultRow> */
    public function forDate(string $businessDate, ?int $islandNumber, string $sort, string $direction): Collection
    {
        $rows = DailyResult::query()
            ->onBusinessDate($businessDate)
            ->onIsland($islandNumber)
            ->with('machine')
            ->get()
            ->map(function (DailyResult $result) {
                $metrics = $this->calculator->calculate(
                    $result->out_balls,
                    $result->safe_balls,
                    $result->sales_balls,
                    (float) $result->machine->ball_unit_price,
                );

                return new DailyResultRow(
                    machineNumber: $result->machine->number,
                    islandNumber: $result->machine->island_number,
                    modelName: $result->machine->model_name,
                    outBalls: $result->out_balls,
                    safeBalls: $result->safe_balls,
                    ballDifference: $metrics->ballDifference,
                    payoutRate: $metrics->payoutRate,
                    salesAmount: $metrics->salesAmount,
                );
            });

        return $this->sort($rows, $sort, $direction);
    }

    /** @param Collection<int, DailyResultRow> $rows */
    private function sort(Collection $rows, string $sort, string $direction): Collection
    {
        if ($sort !== 'ball_difference') {
            return $rows->values();
        }

        $sorted = $rows->sortBy(fn (DailyResultRow $row) => $row->ballDifference, descending: $direction === 'desc');

        return $sorted->values();
    }
}

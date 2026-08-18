<?php

namespace App\QueryObjects;

use App\Models\DailyResult;
use App\Models\Machine;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * /machines 画面向けの機種別集計クエリ（直近N日）。
 *
 * 台数の平均・合計値が中心のため、行ごとの計算を担う
 * App\Services\MachineStatsCalculator には寄せず、集計をDBに任せる。
 */
final class MachineSummaryQuery
{
    /** @return Collection<int, MachineSummaryRow> */
    public function forLastDays(int $days): Collection
    {
        $latestDate = DailyResult::latestBusinessDate();

        if ($latestDate === null) {
            return collect();
        }

        $fromDate = CarbonImmutable::parse($latestDate)->subDays($days - 1)->toDateString();

        $machineCounts = Machine::query()
            ->selectRaw('model_name, COUNT(*) as machine_count')
            ->groupBy('model_name')
            ->pluck('machine_count', 'model_name');

        return DailyResult::query()
            ->join('machines', 'machines.id', '=', 'daily_results.machine_id')
            ->whereBetween('daily_results.business_date', [$fromDate, $latestDate])
            ->selectRaw('machines.model_name as model_name')
            ->selectRaw('AVG(daily_results.out_balls) as average_out_balls')
            ->selectRaw('AVG(CASE WHEN daily_results.out_balls > 0 THEN daily_results.safe_balls * 100.0 / daily_results.out_balls END) as average_payout_rate')
            ->selectRaw('SUM(daily_results.out_balls - daily_results.safe_balls) as total_ball_difference')
            ->groupBy('machines.model_name')
            ->orderBy('machines.model_name')
            ->get()
            ->map(fn ($row) => new MachineSummaryRow(
                modelName: $row->model_name,
                machineCount: (int) ($machineCounts[$row->model_name] ?? 0),
                averageOutBalls: (float) $row->average_out_balls,
                averagePayoutRate: $row->average_payout_rate !== null ? (float) $row->average_payout_rate : null,
                totalBallDifference: (int) $row->total_ball_difference,
            ));
    }
}

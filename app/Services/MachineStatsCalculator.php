<?php

namespace App\Services;

use App\Services\Stats\MachineDailyMetrics;

/**
 * 台の日次計数指標を算出する純粋なドメインロジック。
 *
 * Laravelの機能（Eloquent, ヘルパ関数等）には一切依存しない。
 * 引数・戻り値はプリミティブ型と値オブジェクトのみで構成され、
 * フレームワークを外してもこのクラス単体で動作する。
 */
final class MachineStatsCalculator
{
    public function calculate(int $outBalls, int $safeBalls, int $salesBalls, float $ballUnitPrice): MachineDailyMetrics
    {
        return new MachineDailyMetrics(
            ballDifference: self::ballDifference($outBalls, $safeBalls),
            payoutRate: self::payoutRate($outBalls, $safeBalls),
            operationVolume: self::operationVolume($outBalls),
            salesAmount: self::machineSales($salesBalls, $ballUnitPrice),
        );
    }

    /**
     * 差玉 = アウト - セーフ。
     *
     * プラスが店側の黒字（＝客側の負け）を意味する。
     * 一般的な「差玉＝お客様の増減（勝ち＝プラス）」という感覚とは
     * 符号が逆であることに注意。
     */
    public static function ballDifference(int $outBalls, int $safeBalls): int
    {
        return $outBalls - $safeBalls;
    }

    /**
     * 出玉率(%) = セーフ / アウト * 100。
     *
     * 100を超えると店側から見て赤字（客側の勝ち）を意味する。
     * out_balls が0の場合はゼロ除算を避けるため null を返す
     * （開店前・稼働なしなど、率として意味を持たない状態）。
     */
    public static function payoutRate(int $outBalls, int $safeBalls): ?float
    {
        if ($outBalls === 0) {
            return null;
        }

        return $safeBalls / $outBalls * 100;
    }

    /** 稼働は out_balls（アウト玉数）で代替評価する。 */
    public static function operationVolume(int $outBalls): int
    {
        return $outBalls;
    }

    /** 台売上(円) = 売上玉 * 貸玉単価 */
    public static function machineSales(int $salesBalls, float $ballUnitPrice): float
    {
        return $salesBalls * $ballUnitPrice;
    }
}

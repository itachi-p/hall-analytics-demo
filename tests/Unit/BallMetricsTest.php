<?php

namespace Tests\Unit;

use App\Services\MachineStatsCalculator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * App\Services\MachineStatsCalculator の境界値分析。
 *
 * Laravelを一切ブートストラップしない素のPHPUnit\Framework\TestCaseを継承する。
 * これはMachineStatsCalculatorがフレームワークに依存しないことの裏付けでもある。
 */
final class BallMetricsTest extends TestCase
{
    #[Test]
    public function 出玉率がちょうど100パーセントのときアウトとセーフが等しく差玉は0になる(): void
    {
        // Arrange
        $outBalls = 10000;
        $safeBalls = 10000;

        // Act
        $ballDifference = MachineStatsCalculator::ballDifference($outBalls, $safeBalls);
        $payoutRate = MachineStatsCalculator::payoutRate($outBalls, $safeBalls);

        // Assert
        $this->assertSame(0, $ballDifference);
        $this->assertSame(100.0, $payoutRate);
    }

    #[Test]
    public function 出玉率が99点9パーセントのとき店側黒字側の境界のすぐ内側である(): void
    {
        // Arrange
        $outBalls = 10000;
        $safeBalls = 9990;

        // Act
        $payoutRate = MachineStatsCalculator::payoutRate($outBalls, $safeBalls);
        $ballDifference = MachineStatsCalculator::ballDifference($outBalls, $safeBalls);

        // Assert
        $this->assertSame(99.9, $payoutRate);
        $this->assertGreaterThan(0, $ballDifference);
    }

    #[Test]
    public function 出玉率が100点1パーセントのとき店側赤字側の境界のすぐ外側である(): void
    {
        // Arrange
        $outBalls = 10000;
        $safeBalls = 10010;

        // Act
        $payoutRate = MachineStatsCalculator::payoutRate($outBalls, $safeBalls);
        $ballDifference = MachineStatsCalculator::ballDifference($outBalls, $safeBalls);

        // Assert
        $this->assertSame(100.1, $payoutRate);
        $this->assertLessThan(0, $ballDifference);
    }

    #[Test]
    public function アウトが0のとき出玉率はnullでありゼロ除算しない(): void
    {
        // Arrange
        $outBalls = 0;
        $safeBalls = 0;

        // Act
        $payoutRate = MachineStatsCalculator::payoutRate($outBalls, $safeBalls);

        // Assert
        $this->assertNull($payoutRate);
    }

    #[Test]
    public function 差玉がプラスのとき店側黒字を意味する符号の回帰テスト(): void
    {
        // Arrange: アウトよりセーフが少ない = 店がその分だけ多く回収している状態
        $outBalls = 10000;
        $safeBalls = 8000;

        // Act
        $ballDifference = MachineStatsCalculator::ballDifference($outBalls, $safeBalls);

        // Assert: 差玉はプラス、かつ「アウト - セーフ」の符号のまま（店側黒字）であることを固定する
        $this->assertSame(2000, $ballDifference);
        $this->assertGreaterThan(0, $ballDifference);
    }
}

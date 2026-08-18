<?php

namespace Tests\Unit;

use App\Services\Replay\Exceptions\DailyReplayLimitExceededException;
use App\Services\Replay\Exceptions\InsufficientBallSavingsException;
use App\Services\Replay\Exceptions\ReplayLimitExceededException;
use App\Services\Replay\Exceptions\StoreMismatchException;
use App\Services\ReplayService;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * App\Services\ReplayService の同値分割・境界値テスト。
 *
 * Laravelを一切ブートストラップしない素のPHPUnit\Framework\TestCaseを継承する。
 * これはReplayServiceがフレームワークに依存しないことの裏付けでもある。
 */
final class ReplayServiceTest extends TestCase
{
    private ReplayService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new ReplayService();
    }

    /** @param array<string, mixed> $overrides */
    private function member(array $overrides = []): array
    {
        return array_merge([
            'id' => 1,
            'store_id' => 1,
            'ball_saving_balance' => 10000,
            'today_replay_total' => 0,
        ], $overrides);
    }

    /** @param array<string, mixed> $overrides */
    private function store(array $overrides = []): array
    {
        return array_merge([
            'id' => 1,
            'replay_fee_rate' => 0.0,
            'daily_replay_limit' => 2500,
        ], $overrides);
    }

    #[Test]
    public function 要求玉数が店舗の1日あたり上限ちょうど2500のとき成功する(): void
    {
        // Arrange
        $member = $this->member();
        $store = $this->store(['daily_replay_limit' => 2500]);

        // Act
        $result = $this->service->replay($member, $store, 2500);

        // Assert
        $this->assertSame(2500, $result->requestedBalls);
    }

    #[Test]
    public function 要求玉数が店舗の1日あたり上限を1玉超える2501のとき例外が投げられる(): void
    {
        // Arrange
        $member = $this->member();
        $store = $this->store(['daily_replay_limit' => 2500]);

        // Act & Assert
        $this->expectException(ReplayLimitExceededException::class);
        $this->service->replay($member, $store, 2501);
    }

    #[Test]
    public function 要求玉数が貯玉残高ちょうどのとき成功する(): void
    {
        // Arrange
        $member = $this->member(['ball_saving_balance' => 1000]);
        $store = $this->store();

        // Act
        $result = $this->service->replay($member, $store, 1000);

        // Assert
        $this->assertSame(1000, $result->requestedBalls);
    }

    #[Test]
    public function 要求玉数が貯玉残高を1玉超えるとき例外が投げられる(): void
    {
        // Arrange
        $member = $this->member(['ball_saving_balance' => 1000]);
        $store = $this->store();

        // Act & Assert
        $this->expectException(InsufficientBallSavingsException::class);
        $this->service->replay($member, $store, 1001);
    }

    #[Test]
    public function 会員の所属店舗と異なる店舗を指定すると専用の例外が投げられる(): void
    {
        // Arrange
        $member = $this->member(['store_id' => 1]);
        $store = $this->store(['id' => 2]);

        // Act & Assert
        $this->expectException(StoreMismatchException::class);
        $this->service->replay($member, $store, 100);
    }

    #[Test]
    public function 当日の再プレイ累計が上限に達している状態でさらに要求すると例外が投げられる(): void
    {
        // Arrange: 累計は既に上限(2500)に達しており、要求自体は1玉のみ（単発の上限チェックには抵触しない）
        $member = $this->member(['today_replay_total' => 2500]);
        $store = $this->store(['daily_replay_limit' => 2500]);

        // Act & Assert
        $this->expectException(DailyReplayLimitExceededException::class);
        $this->service->replay($member, $store, 1);
    }

    #[Test]
    public function 手数料5パーセントで1000玉要求すると950玉払出され貯玉残高からは1000玉が減算される(): void
    {
        // Arrange
        $member = $this->member(['ball_saving_balance' => 10000]);
        $store = $this->store(['replay_fee_rate' => 0.05]);

        // Act
        $result = $this->service->replay($member, $store, 1000);

        // Assert: 払出玉数(手数料控除後)と貯玉残高からの減算額(要求玉数の全額)は別物であり、取り違えていないこと
        $this->assertSame(950, $result->paidOutBalls);
        $this->assertSame(1000, $result->balanceDeduction);
    }

    #[Test]
    public function 手数料の端数は切り捨てられる(): void
    {
        // Arrange: 1001 * 5% = 50.05 → 切り捨てで50
        $member = $this->member(['ball_saving_balance' => 10000]);
        $store = $this->store(['replay_fee_rate' => 0.05]);

        // Act
        $result = $this->service->replay($member, $store, 1001);

        // Assert
        $this->assertSame(50, $result->feeBalls);
        $this->assertSame(951, $result->paidOutBalls);
    }
}

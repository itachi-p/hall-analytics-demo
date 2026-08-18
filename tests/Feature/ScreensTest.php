<?php

namespace Tests\Feature;

use App\Models\BallSaving;
use App\Models\DailyResult;
use App\Models\Machine;
use App\Models\Member;
use App\Models\PointTransaction;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** 4画面がいずれも200を返すことを確認する。SQLite in-memory + RefreshDatabaseで実DBに依存しない。 */
final class ScreensTest extends TestCase
{
    use RefreshDatabase;

    private function seedMinimalFixture(): void
    {
        // Arrange共通部: 各画面の集計クエリが実データを1件以上処理できることも合わせて確認する
        $store = Store::create([
            'name' => 'テスト店舗',
            'replay_fee_rate' => 0.05,
            'daily_replay_limit' => 2500,
        ]);

        $machine = Machine::create([
            'number' => 101,
            'model_name' => 'テスト機',
            'island_number' => 1,
            'ball_unit_price' => 4.0,
        ]);

        DailyResult::create([
            'business_date' => now()->toDateString(),
            'machine_id' => $machine->id,
            'out_balls' => 30000,
            'safe_balls' => 28000,
            'sales_balls' => 15000,
        ]);

        $member = Member::create([
            'member_number' => 'M00001',
            'name' => 'テスト太郎',
            'store_id' => $store->id,
        ]);

        BallSaving::create([
            'member_id' => $member->id,
            'store_id' => $store->id,
            'balance' => 1000,
        ]);

        PointTransaction::create([
            'member_id' => $member->id,
            'type' => 'earn',
            'amount' => 100,
            'reason' => 'テスト付与',
            'occurred_at' => now(),
        ]);
    }

    #[Test]
    public function results画面は200を返す(): void
    {
        // Arrange
        $this->seedMinimalFixture();

        // Act
        $response = $this->get('/results');

        // Assert
        $response->assertOk();
    }

    #[Test]
    public function machines画面は200を返す(): void
    {
        // Arrange
        $this->seedMinimalFixture();

        // Act
        $response = $this->get('/machines');

        // Assert
        $response->assertOk();
    }

    #[Test]
    public function members画面は200を返す(): void
    {
        // Arrange
        $this->seedMinimalFixture();

        // Act
        $response = $this->get('/members');

        // Assert
        $response->assertOk();
    }

    #[Test]
    public function replay画面は200を返す(): void
    {
        // Arrange
        $this->seedMinimalFixture();

        // Act
        $response = $this->get('/replay');

        // Assert
        $response->assertOk();
    }
}

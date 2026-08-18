<?php

namespace Tests\Feature;

use App\Models\BallSaving;
use App\Models\Member;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** /replay に業務ルール上「不正」な玉数をPOSTした際に、エラーメッセージが画面に表示されることを確認する。 */
final class ReplayValidationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function 貯玉残高を超える玉数をpostすると再プレイ画面にエラーメッセージが表示される(): void
    {
        // Arrange: 貯玉残高100玉の会員に対して、それを超える200玉を要求する
        $store = Store::create([
            'name' => 'テスト店舗',
            'replay_fee_rate' => 0.05,
            'daily_replay_limit' => 2500,
        ]);

        $member = Member::create([
            'member_number' => 'M00001',
            'name' => 'テスト太郎',
            'store_id' => $store->id,
        ]);

        BallSaving::create([
            'member_id' => $member->id,
            'store_id' => $store->id,
            'balance' => 100,
        ]);

        // Act
        $postResponse = $this->from('/replay')->post('/replay', [
            'member_id' => $member->id,
            'store_id' => $store->id,
            'requested_balls' => 200,
        ]);
        $pageResponse = $this->get('/replay');

        // Assert
        $postResponse->assertRedirect('/replay');
        $pageResponse->assertOk();
        $pageResponse->assertSee('貯玉残高が不足しています', escape: false);
    }
}

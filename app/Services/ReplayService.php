<?php

namespace App\Services;

use App\Services\Replay\Exceptions\DailyReplayLimitExceededException;
use App\Services\Replay\Exceptions\InsufficientBallSavingsException;
use App\Services\Replay\Exceptions\ReplayLimitExceededException;
use App\Services\Replay\Exceptions\StoreMismatchException;
use App\Services\Replay\ReplayResult;

/**
 * 再プレイ（貯玉を使った玉貸し）の判定・計算を行う純粋なドメインロジック。
 *
 * Laravelの機能（Eloquent, DB, ヘルパ関数等）には一切依存しない。
 * DBアクセス（貯玉残高の取得、当日累計の集計、結果の永続化）は
 * すべて呼び出し側（コントローラ等）の責務であり、このクラスは
 * プリミティブ型の配列を受け取り値オブジェクトを返すだけの計算機として動作する。
 * 永続化を行う場合、呼び出し側でDBトランザクションによって
 * 「貯玉残高の減算」と「払出履歴の記録」の整合性を担保すること。
 */
final class ReplayService
{
    /**
     * @param array{id: int, store_id: int, ball_saving_balance: int, today_replay_total: int} $member
     *        today_replay_total: 当日、当該店舗ですでに払い出した再プレイ玉数の累計（呼び出し側が事前集計して渡す）
     * @param array{id: int, replay_fee_rate: float, daily_replay_limit: int} $store
     *
     * @throws StoreMismatchException 会員の所属店舗と引き出し先店舗が不一致の場合
     * @throws InsufficientBallSavingsException 要求玉数が貯玉残高を超える場合
     * @throws ReplayLimitExceededException 要求玉数が店舗の1日あたり上限を超える場合
     * @throws DailyReplayLimitExceededException 当日の再プレイ累計＋要求玉数が上限を超える場合
     */
    public function replay(array $member, array $store, int $requestedBalls): ReplayResult
    {
        if ($member['store_id'] !== $store['id']) {
            throw StoreMismatchException::create($member['store_id'], $store['id']);
        }

        if ($requestedBalls > $member['ball_saving_balance']) {
            throw InsufficientBallSavingsException::create($requestedBalls, $member['ball_saving_balance']);
        }

        if ($requestedBalls > $store['daily_replay_limit']) {
            throw ReplayLimitExceededException::create($requestedBalls, $store['daily_replay_limit']);
        }

        if ($member['today_replay_total'] + $requestedBalls > $store['daily_replay_limit']) {
            throw DailyReplayLimitExceededException::create($member['today_replay_total'], $requestedBalls, $store['daily_replay_limit']);
        }

        // 手数料率を控除（切り捨て）した玉数を払出。貯玉残高からは要求玉数の全額を引く。
        $feeBalls = (int) floor($requestedBalls * $store['replay_fee_rate']);
        $paidOutBalls = $requestedBalls - $feeBalls;

        return new ReplayResult(
            requestedBalls: $requestedBalls,
            feeBalls: $feeBalls,
            paidOutBalls: $paidOutBalls,
            balanceDeduction: $requestedBalls,
        );
    }
}

<?php

namespace App\Services\Replay;

/**
 * ReplayService::replay() の計算結果を保持する値オブジェクト。
 *
 * Laravel/Eloquentには一切依存しない。プリミティブ型のみで構成される。
 * 永続化（貯玉残高の減算・履歴の保存）は呼び出し側の責務。
 */
final readonly class ReplayResult
{
    public function __construct(
        public int $requestedBalls,
        public int $feeBalls,
        public int $paidOutBalls,
        public int $balanceDeduction,
    ) {
    }
}

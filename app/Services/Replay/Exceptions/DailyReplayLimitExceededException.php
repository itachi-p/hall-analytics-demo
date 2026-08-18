<?php

namespace App\Services\Replay\Exceptions;

/** 当日の再プレイ累計 + 要求玉数 が店舗の1日あたり再プレイ上限を超える場合にスローされる。 */
final class DailyReplayLimitExceededException extends ReplayValidationException
{
    public static function create(int $todayReplayTotal, int $requestedBalls, int $dailyLimit): self
    {
        return new self("Today's replay total of {$todayReplayTotal} plus requested {$requestedBalls} balls exceeds the store's daily replay limit of {$dailyLimit}.");
    }
}

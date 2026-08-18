<?php

namespace App\Services\Replay\Exceptions;

/** 単発の要求玉数が店舗の1日あたり再プレイ上限を超える場合にスローされる。 */
final class ReplayLimitExceededException extends ReplayValidationException
{
    public static function create(int $requestedBalls, int $dailyLimit): self
    {
        return new self("Requested {$requestedBalls} balls exceeds the store's daily replay limit of {$dailyLimit}.");
    }
}

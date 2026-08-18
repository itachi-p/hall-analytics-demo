<?php

namespace App\Services\Replay\Exceptions;

/** 要求玉数が貯玉残高を超える場合にスローされる。 */
final class InsufficientBallSavingsException extends ReplayValidationException
{
    public static function create(int $requestedBalls, int $balance): self
    {
        return new self("Requested {$requestedBalls} balls exceeds ball savings balance of {$balance}.");
    }
}

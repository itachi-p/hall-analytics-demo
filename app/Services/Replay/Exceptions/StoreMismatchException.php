<?php

namespace App\Services\Replay\Exceptions;

/** 会員の所属店舗と引き出し先店舗が一致しない場合にスローされる。 */
final class StoreMismatchException extends ReplayValidationException
{
    public static function create(int $memberStoreId, int $requestedStoreId): self
    {
        return new self("Member belongs to store {$memberStoreId}, but replay was requested at store {$requestedStoreId}.");
    }
}

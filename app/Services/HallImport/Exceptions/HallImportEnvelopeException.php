<?php

namespace App\Services\HallImport\Exceptions;

/** JSON全体の必須項目・型が不正で、取込そのものを開始できない場合にスローされる。 */
final class HallImportEnvelopeException extends \RuntimeException
{
    /** @param list<string> $messages */
    public static function fromMessages(array $messages): self
    {
        return new self(implode(' / ', $messages));
    }
}

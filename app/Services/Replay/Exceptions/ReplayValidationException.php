<?php

namespace App\Services\Replay\Exceptions;

/** ReplayService のバリデーション例外の共通基底クラス。純粋なPHP例外で、Laravelには依存しない。 */
abstract class ReplayValidationException extends \RuntimeException
{
}

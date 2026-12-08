<?php

namespace Foziluff\SmsRason\Exceptions;

use RuntimeException;

/**
 * Любое SMS, которое не ушло. Причину говорит класс исключения: ловите конкретный класс
 * и показывайте пользователю свой текст, на языке своего проекта. getMessage() — для логов.
 */
abstract class SmsException extends RuntimeException
{
    protected const string MESSAGE = 'The SMS was not sent.';

    public function __construct()
    {
        parent::__construct(static::MESSAGE);
    }
}

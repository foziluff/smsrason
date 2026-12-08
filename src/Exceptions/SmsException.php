<?php

namespace Foziluff\SmsRason\Exceptions;

use RuntimeException;

/**
 * Any SMS that was not sent. The exception class tells the reason: catch the concrete class and show
 * the user your own text, in your project's language. getMessage() is for logs.
 */
abstract class SmsException extends RuntimeException
{
    protected const string MESSAGE = 'The SMS was not sent.';

    public function __construct()
    {
        parent::__construct(static::MESSAGE);
    }
}

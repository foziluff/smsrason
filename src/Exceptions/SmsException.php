<?php

namespace Foziluff\SmsRason\Exceptions;

use Illuminate\Support\Facades\Lang;
use RuntimeException;

/**
 * Любое SMS, которое не ушло. Ловите его в фоновых отправках; конкретный класс говорит причину,
 * а getMessage() — готовый текст для человека (ru/en).
 */
abstract class SmsException extends RuntimeException
{
    /** Ключ перевода в smsrason::errors. */
    protected const string KEY = 'gateway_unavailable';

    public function __construct()
    {
        $message = Lang::get('smsrason::errors.'.static::KEY);

        parent::__construct(is_string($message) ? $message : static::KEY);
    }
}

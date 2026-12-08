<?php

namespace Foziluff\SmsRason\Exceptions;

/** Шлюз недоступен после всех повторов (5xx, таймаут, обрыв). */
class SmsGatewayUnavailableException extends SmsException
{
    protected const string MESSAGE = 'The SMS gateway is unavailable.';
}

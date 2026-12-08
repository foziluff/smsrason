<?php

namespace Foziluff\SmsRason\Exceptions;

/** Шлюз не принял ключ (401). */
class SmsKeyRejectedException extends SmsException
{
    protected const string MESSAGE = 'The SMS gateway rejected the API key.';
}

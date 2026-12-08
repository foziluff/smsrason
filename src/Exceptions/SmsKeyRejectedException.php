<?php

namespace Foziluff\SmsRason\Exceptions;

/** Шлюз не принял ключ (401). */
class SmsKeyRejectedException extends SmsException
{
    protected const string KEY = 'key_rejected';
}

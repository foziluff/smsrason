<?php

namespace Foziluff\SmsRason\Exceptions;

/** The gateway rejected the key (401). */
class SmsKeyRejectedException extends SmsException
{
    protected const string MESSAGE = 'The SMS gateway rejected the API key.';
}

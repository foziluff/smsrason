<?php

namespace Foziluff\SmsRason\Exceptions;

/** SMSRASON_API_KEY is not set. */
class SmsNotConfiguredException extends SmsException
{
    protected const string MESSAGE = 'SMS is not configured: set SMSRASON_API_KEY.';
}

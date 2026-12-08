<?php

namespace Foziluff\SmsRason\Exceptions;

/** SMSRASON_API_KEY or SMSRASON_URL is not set. */
class SmsNotConfiguredException extends SmsException
{
    protected const string MESSAGE = 'SMS is not configured: set SMSRASON_API_KEY.';
}

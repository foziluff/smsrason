<?php

namespace Foziluff\SmsRason\Exceptions;

/** The per-minute limit is reached (429). */
class SmsRateLimitedException extends SmsException
{
    protected const string MESSAGE = 'The per-minute SMS limit is reached.';
}

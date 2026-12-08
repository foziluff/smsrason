<?php

namespace Foziluff\SmsRason\Exceptions;

/** Исчерпан лимит в минуту (429). */
class SmsRateLimitedException extends SmsException
{
    protected const string KEY = 'rate_limited';
}

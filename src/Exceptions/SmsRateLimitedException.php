<?php

namespace Foziluff\SmsRason\Exceptions;

/** Исчерпан лимит в минуту (429). */
class SmsRateLimitedException extends SmsException
{
    protected const string MESSAGE = 'The per-minute SMS limit is reached.';
}

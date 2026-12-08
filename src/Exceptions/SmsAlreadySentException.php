<?php

namespace Foziluff\SmsRason\Exceptions;

/** The reference was already used with another phone or text (409). */
class SmsAlreadySentException extends SmsException
{
    protected const string MESSAGE = 'This reference was already used with another phone or text.';
}

<?php

namespace Foziluff\SmsRason\Exceptions;

/** Этот reference уже использован с другим текстом или номером (409). */
class SmsAlreadySentException extends SmsException
{
    protected const string MESSAGE = 'This reference was already used with another phone or text.';
}

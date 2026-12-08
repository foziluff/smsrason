<?php

namespace Foziluff\SmsRason\Exceptions;

/** Этот reference уже использован с другим текстом или номером (409). */
class SmsAlreadySentException extends SmsException
{
    protected const string KEY = 'already_sent';
}

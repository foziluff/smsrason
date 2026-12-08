<?php

namespace Foziluff\SmsRason\Exceptions;

/** Аккаунт заблокирован или ключ не для интеграции (403). */
class SmsAccountBlockedException extends SmsException
{
    protected const string KEY = 'account_blocked';
}

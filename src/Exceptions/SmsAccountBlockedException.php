<?php

namespace Foziluff\SmsRason\Exceptions;

/** Аккаунт заблокирован или ключ не для интеграции (403). */
class SmsAccountBlockedException extends SmsException
{
    protected const string MESSAGE = 'The SMS gateway denied access: the account is blocked or the key is not an integration key.';
}

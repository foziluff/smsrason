<?php

namespace Foziluff\SmsRason\Exceptions;

/** The balance is too low (402). */
class SmsBalanceInsufficientException extends SmsException
{
    protected const string MESSAGE = 'The SMS gateway balance is too low.';
}

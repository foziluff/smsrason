<?php

namespace Foziluff\SmsRason\Exceptions;

/** Не хватает денег на балансе (402). */
class SmsBalanceInsufficientException extends SmsException
{
    protected const string MESSAGE = 'The SMS gateway balance is too low.';
}
